<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Agents\Commands\BindAgentContainer\BindAgentContainerCommand;
use App\Agents\Commands\ClaimContainerStart\ClaimContainerStartCommand;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Contracts\PipelineRunner;
use App\Bus\Enums\CommandEntry;
use App\Docker\ContainerOwnership;
use App\Docker\ContainerStarter;
use App\Docker\Contracts\DockerApi;
use App\Docker\DockerRequestDeadline;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\CreatedContainer;
use App\Docker\Dtos\Mount;
use App\Docker\Exceptions\ImageBuildFailed;
use App\Docker\Exceptions\MountsRefused;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\Dtos\AgentRun;
use App\Drivers\Dtos\RunExit;
use App\Drivers\Enums\AgentContainerAccess;
use App\Drivers\Pipelines\PrepareAgentContainerPipeline;
use App\Projects\Dtos\ProjectMountConfiguration;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Project\ProjectService;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Data\ExecutionPolicy;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;
use App\Sessions\SessionTokenService;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Container\Attributes\Config;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use SensitiveParameter;

/**
 * Starts a run of an agent in a container of its driver's image: the driver's command, the agent's home volume, its
 * account's login and its session's skills mounted read-only where the driver reads them, and the journal's address and
 * the agent's token, with which its hooks and MCP calls reach the journal.
 */
final readonly class AgentContainerService
{
    /**
     * The host name the journal has inside an agent's container.
     */
    public const string JOURNAL_HOST = 'journal';

    public const string JOURNAL_URL = 'http://'.self::JOURNAL_HOST.':54700';

    public const string TURN_LABEL = 'journal.turn';

    public const string SESSION_LABEL = 'journal.session';

    /**
     * Marks a session's work container, the one its watched processes run in.
     */
    public const string WORK_LABEL = 'journal.work';

    /**
     * The home folder of the agent's user in every agent image.
     */
    private const string HOME = '/home/agent';

    /**
     * The temporary folder of every agent image.
     */
    private const string TEMPORARY = '/tmp';

    /**
     * What a work container runs: nothing but waiting, so the processes started in it keep a container to live in.
     */
    private const array WAITING_COMMAND = [
        'sleep',
        'infinity',
    ];

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SessionTurnResolver $turn,

        // ----------[ Dependencies ]----------

        private DockerApi $docker,
        private AgentImageService $images,
        private SessionTokenService $tokens,
        private ProjectService $projects,
        private FileService $files,
        private PipelineRunner $pipelines,
        private ContainerStarter $starter,
        private AgentContainerPreparation $preparation,
        private DockerRequestDeadline $deadline,
        private SessionDriverLock $locks,
        private JournalCommandDispatcher $commands,
        private ContainerOwnership $ownership,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
        #[Config('journal.accounts.root')]
        private string $accounts,
        #[Config('journal.accounts.session_skills_root')]
        private string $sessionSkills,

    ) {}

    /**
     * Runs the turn in a container of the driver, once, and gives its id: a container of this turn an earlier try left
     * is taken over instead of starting another, so a prompt is never sent twice; one of anything else is never touched.
     *
     * @throws StartRefused when the container under the turn's name belongs to something else
     * @throws ImageBuildFailed when the driver's image cannot be built
     * @throws MountsRefused when Docker refuses the container's mounts
     */
    public function run(
        ContainerDriver $driver,
        AgentSession $session,
        SessionTurn $turn,
        AgentContainerAccess $access,
    ): string {
        $this->preparation->assertAvailable($session->id);

        return $this->deadline->duringDispatch(fn () => $this->startTurn($driver, $session, $turn, $access));
    }

    private function startTurn(
        ContainerDriver $driver,
        AgentSession $session,
        SessionTurn $turn,
        AgentContainerAccess $access,
    ): string {
        $plan = $this->withExportLock(fn () => $this->plan($driver, $session, $turn, $access));
        $container = $this->preparation->untilBound(
            $session->id,
            fn () => $this->prepareLocked($plan),
            fn (Container $made) => $this->bind($turn, $made),
        );

        $this->startOrObserve($plan, $container);

        return $container->id;
    }

    /**
     * How the turn's container ended: cleanly on exit code 0, else failed with the last line it printed; none while it
     * runs or before it ran.
     *
     * @return Option<RunExit>
     */
    public function exitOf(SessionTurn $turn): Option
    {
        if ($turn->container_id === null) {
            return None::create();
        }

        $state = $this->docker->inspectContainer($turn->container_id)->state;
        $exitCode = $state->endedExitCode();

        if ($exitCode->isEmpty()) {
            return None::create();
        }

        if ($exitCode->get() === 0) {
            return Some::create(RunExit::clean());
        }

        $output = $this->docker->containerLogs($turn->container_id);

        $failure = self::lastLineOf($output);

        return Some::create(RunExit::failed($failure));
    }

    /**
     * Stops the session's container, when it has one.
     */
    public function stop(AgentSession $session): void
    {
        $live = $this->turn->liveFor($session->id)->optional()->resolve();
        $starting = $live->filter(self::isStarting(...));

        if ($starting->isDefined()) {
            $turn = $starting->get();
            $found = $this->findOwnedTurn($turn);

            if ($found !== null && $found->isRunning()) {
                $this->locks->assertHeld($session->id);
                $this->docker->stopContainer($found->id);
            }
        }

        if ($session->container_id !== null) {
            $this->docker->stopContainer($session->container_id);
        }
    }

    /**
     * The container the session's watched processes run in, beside its turns: the driver's image with the agent's home
     * and the session's projects mounted, holding no token and waiting until the session ends, so a process outlives
     * the turn that started it. One left running is used again; one that stopped is replaced.
     */
    public function workContainerOf(ContainerDriver $driver, AgentSession $session): Container
    {
        return $this->locks->within($session->id, fn () => $this->prepareWork($driver, $session));
    }

    private function prepareWork(ContainerDriver $driver, AgentSession $session): Container
    {
        $name = self::workContainerName($session);
        $found = $this->docker->findContainer($name);

        if ($found !== null && $this->docker->inspectContainer($found->id)->isRunning()) {
            return new Container($found->id, $name);
        }

        if ($found !== null) {
            $this->docker->removeContainer($found->id);
        }

        $image = $this->images->prepare($driver);
        $this->docker->buildImage($image);

        $start = $this->workStartOf($driver, $session, $name);

        return $this->startContainer($this->ownership->mark($start));
    }

    /**
     * Stops and removes the session's work container, with every watched process still running in it, when it has one.
     */
    public function endWork(AgentSession $session): void
    {
        if (! $session->hasRunInContainer()) {
            return;
        }

        $this->locks->within($session->id, fn () => $this->removeWork($session));
    }

    private function removeWork(AgentSession $session): void
    {
        $name = self::workContainerName($session);
        $found = $this->docker->findContainer($name);

        if ($found === null || ! $found->hasLabel(self::WORK_LABEL, $session->id)) {
            return;
        }

        $this->docker->removeContainer($found->id);
    }

    /**
     * Kills the turn's container at once; a turn that started none has no run to end.
     */
    public function endRun(SessionTurn $turn): void
    {
        $this->locks->within($turn->session_id, fn () => $this->killOwnedTurn($turn));
    }

    private function killOwnedTurn(SessionTurn $turn): void
    {
        $found = $this->findOwnedTurn($turn);

        if ($found !== null && $found->isRunning()) {
            $this->locks->assertHeld($turn->session_id);
            $this->docker->killContainer($found->id);
        }
    }

    private function findOwnedTurn(SessionTurn $turn): ContainerInspection|null
    {
        $found = $this->docker->findContainer($turn->container_id ?? $turn->container_name);

        if ($found === null || ! $this->belongsToTurn($found, $turn)) {
            return null;
        }

        return $found;
    }

    /**
     * Builds the driver's image when it changed, and starts the agent's container under the turn's name, labelled with the
     * turn and its session so the container is found by them again; it starts in the first project's folder, or in
     * scratch when the session has no project.
     *
     * @param  list<ProjectMountConfiguration>  $projects  the project it starts in first
     */
    public function start(
        ContainerDriver $driver,
        AgentRun $run,
        string $turnId,
        string $name,
        #[SensitiveParameter]
        string $journalToken,
        array $projects,
    ): Container {
        $image = $this->images->prepare($driver);
        $this->docker->buildImage($image);

        $start = $this->startOf($driver, $run, $turnId, $name, $journalToken, $projects);

        return $this->startContainer($start);
    }

    public function startDigest(ContainerDriver $driver, AgentSession $session, SessionTurn $turn): string
    {
        return $this->withExportLock(fn () => $this->plannedStart($driver, $session, $turn, '')->digest());
    }

    /**
     * @param  list<ProjectMountConfiguration>  $projects
     */
    private function startOf(
        ContainerDriver $driver,
        AgentRun $run,
        string $turnId,
        string $name,
        #[SensitiveParameter]
        string $journalToken,
        array $projects,
    ): ContainerStart {
        $command = $driver->command($run);

        $mounts = [
            $this->homeOf($driver, $run->agent),
            $this->credentialsOf($driver, $run),
            $this->accountOf($run),
            $this->skillsOf($driver, $run),
            $this->temporaryOf($run->session),
            ...$this->workspaceMountsOf($projects, $run->session),
        ];

        $workingFolder = $this->workingFolderOf($projects);

        $labels = [
            self::TURN_LABEL => $turnId,
            self::SESSION_LABEL => $run->session,
        ];

        if ($projects !== []) {
            $placements = array_map(self::mountDigestOf(...), $projects);
            $labels['journal.placement'] = hash('sha256', implode(':', $placements));
        }

        return new ContainerStart(
            $driver->name(),
            $name,
            $command,
            ['JOURNAL_URL' => self::JOURNAL_URL, 'JOURNAL_TOKEN' => $journalToken],
            [self::JOURNAL_HOST => $this->journalAddress],
            $mounts,
            $labels,
            $workingFolder,
        );
    }

    /**
     * The agent's home folder under its driver, a volume that outlives each run, so the next run continues its
     * native session; a volume per driver is filled from that driver's own image, so a switched driver owns its home.
     */
    private function homeOf(ContainerDriver $driver, string $agentId): Mount
    {
        return new Mount("journal-agent-home-{$agentId}-{$driver->key()}", self::HOME, false);
    }

    /**
     * Every project's mounts, or the session's scratch folder when it has no project.
     *
     * @param  list<ProjectMountConfiguration>  $projects
     * @return list<Mount>
     */
    private function workspaceMountsOf(array $projects, string $sessionId): array
    {
        if ($projects === []) {
            return [$this->scratchOf($sessionId)];
        }

        return array_merge(...array_map(fn (ProjectMountConfiguration $project) => $project->mounts(), $projects));
    }

    /**
     * The session's temporary folder, one volume shared by its turns and its work container, so a file a turn writes
     * there is found by the process it starts.
     */
    private function temporaryOf(string $sessionId): Mount
    {
        return new Mount("journal-tmp-{$sessionId}", self::TEMPORARY, false);
    }

    /**
     * The scratch folder a session in no project works in, a volume of its own session that outlives each run.
     */
    private function scratchOf(string $sessionId): Mount
    {
        return new Mount("journal-scratch-{$sessionId}", ExecutionPolicy::SCRATCH_FOLDER, false);
    }

    /**
     * The account's login file, named as the driver names it, mounted read-only where the driver reads it.
     */
    private function credentialsOf(ContainerDriver $driver, AgentRun $run): Mount
    {
        $file = basename($driver->credentialsFile());

        return new Mount("{$this->accounts}/{$run->account}/{$file}", $driver->credentialsFile(), true);
    }

    /**
     * The account's whole folder, read-only, for a login the driver reads beside its credentials, such as an API key.
     */
    private function accountOf(AgentRun $run): Mount
    {
        return new Mount("{$this->accounts}/{$run->account}", ContainerDriver::ACCOUNT_FOLDER, true);
    }

    /**
     * The skills the session was handed, mounted read-only where the driver reads skills.
     */
    private function skillsOf(ContainerDriver $driver, AgentRun $run): Mount
    {
        return new Mount("{$this->sessionSkills}/{$run->session}", $driver->skillsFolder(), true);
    }

    private function plan(
        ContainerDriver $driver,
        AgentSession $session,
        SessionTurn $turn,
        AgentContainerAccess $access,
    ): AgentContainerPlan {
        try {
            $token = $this->tokens->tokenForTurn($turn);
            $start = $this->plannedStart($driver, $session, $turn, $token);
        } catch (ProjectFolderRefused $refusal) {
            $this->stopChangedTurn($turn);

            throw $refusal;
        }

        return new AgentContainerPlan($driver, $session, $turn, $start, $access);
    }

    private function stopChangedTurn(SessionTurn $turn): void
    {
        $found = $this->docker->findContainer($turn->container_id ?? $turn->container_name);

        if ($found !== null && $found->isRunning() && $this->belongsToTurn($found, $turn)) {
            $this->docker->stopContainer($found->id);
        }
    }

    private function prepareLocked(AgentContainerPlan $plan): Container
    {
        return $this->withExportLock(fn () => $this->prepare($plan));
    }

    private function prepare(AgentContainerPlan $plan): Container
    {
        $prepared = $this->pipelines->run(PrepareAgentContainerPipeline::class, $plan, CreatedContainer::class);

        return $prepared->container;
    }

    private function startContainer(ContainerStart $start): Container
    {
        return $this->starter->start($start);
    }

    private function bind(SessionTurn $turn, Container $made): bool
    {
        $command = new BindAgentContainerCommand($turn->id, $made->id);

        return $this->commands->runAsJournal(CommandEntry::DriverWorker, 'turn preparation', $command)->get();
    }

    private function startOrObserve(AgentContainerPlan $plan, Container $container): void
    {
        $turn = $plan->turn;
        $found = $plan->inspection();

        if ($found !== null && ($found->isRunning() || $found->state->hasExited())) {
            return;
        }

        if ($found !== null && ! $this->canStartBorrowed($found, $turn)) {
            throw TurnStartUncertain::forTurn($turn->id, 'its prior container start could not be established');
        }

        $claim = new ClaimContainerStartCommand($turn->id, $container->id);
        $claimed = $this->commands->runAsJournal(CommandEntry::DriverWorker, 'turn preparation', $claim)->get();

        if (! $claimed) {
            throw TurnStartUncertain::forTurn($turn->id, 'no first container start claim was committed');
        }

        $this->withExportLock(fn () => $this->expose($plan, $container));
    }

    private function canStartBorrowed(ContainerInspection $found, SessionTurn $turn): bool
    {
        $labels = $found->config->labels;

        if (! $found->state->isCreatedOnly() || ! $this->ownership->hasCreatorOperation($found)) {
            return false;
        }

        if (isset($labels[ContainerOwnership::INSTALLATION])) {
            return $this->ownership->hasScope($labels) && $this->ownership->isVerified();
        }

        return $turn->container_id === $found->id;
    }

    private function expose(AgentContainerPlan $plan, Container $container): void
    {
        $turn = $plan->turn;
        $current = $this->plannedStart($plan->driver, $plan->session, $turn, '');
        $turn->assertContainerStart($current->digest());
        $found = $this->docker->findContainer($container->id);

        if ($found === null || $found->id !== $container->id || ! $this->belongsToTurn($found, $turn)
            || ! $found->state->isCreatedOnly() || ! $found->matchesStart($current->digest())) {
            throw TurnStartUncertain::forTurn($turn->id, 'the bound container changed before starting');
        }

        $this->locks->assertHeld($turn->session_id);

        $this->docker->startContainer($container->id);
    }

    private function belongsToTurn(ContainerInspection $found, SessionTurn $turn): bool
    {
        $matchesBinding = $turn->container_id === null || $turn->container_id === $found->id;

        return $matchesBinding && $found->hasLabel(self::TURN_LABEL, $turn->id)
            && $found->hasLabel(self::SESSION_LABEL, $turn->session_id);
    }

    /**
     * @template TResult
     *
     * @param  \Closure(): TResult  $work
     * @return TResult
     */
    public function withExportLock(\Closure $work): mixed
    {
        $lock = FilePath::in(RootFolder::Project, 'project-exports/start.lock');

        return $this->files->sharedLocked($lock, $work);
    }

    public function routineStart(ContainerDriver $driver, AgentSession $session, SessionTurn $turn): ContainerStart
    {
        return $this->plannedStart($driver, $session, $turn, '');
    }

    private function plannedStart(
        ContainerDriver $driver,
        AgentSession $session,
        SessionTurn $turn,
        #[SensitiveParameter]
        string $token,
    ): ContainerStart {
        $continues = $session->container_id !== null;
        $sessionResource = $session->asResource();
        $turnResource = $turn->asResource();

        $run = new AgentRun(
            $sessionResource->model,
            $sessionResource->effort,
            $turnResource->prompt,
            $turn->credential_folder ?? $sessionResource->accountId,
            $sessionResource->agentId,
            $continues,
            $sessionResource->id,
        );

        $projects = $this->projects->mountsOf($session);

        return $this->startOf($driver, $run, $turn->id, $turn->container_name, $token, $projects);
    }

    public function routineWorkStart(ContainerDriver $driver, AgentSession $session): ContainerStart
    {
        return $this->workStartOf($driver, $session, self::workContainerName($session));
    }

    public static function workContainerName(AgentSession $session): string
    {
        return "journal-work-{$session->id}";
    }

    private function workStartOf(ContainerDriver $driver, AgentSession $session, string $name): ContainerStart
    {
        $projects = $this->projects->mountsOf($session);

        $mounts = [
            $this->homeOf($driver, $session->agent_id),
            $this->temporaryOf($session->id),
            ...$this->workspaceMountsOf($projects, $session->id),
        ];

        $workingFolder = $this->workingFolderOf($projects);

        $labels = [
            self::SESSION_LABEL => $session->id,
            self::WORK_LABEL => $session->id,
        ];

        return new ContainerStart(
            $driver->name(),
            $name,
            self::WAITING_COMMAND,
            mounts: $mounts,
            labels: $labels,
            workingFolder: $workingFolder,
        );
    }

    /**
     * Where a container starts: the first project's folder, or scratch when the session has no project.
     *
     * @param  list<ProjectMountConfiguration>  $projects
     */
    private function workingFolderOf(array $projects): string
    {
        return ($projects[0] ?? null)?->workingFolder() ?? ExecutionPolicy::SCRATCH_FOLDER;
    }

    /**
     * The last line the driver printed, the one that says why it stopped; a driver that printed nothing gets the exit.
     */
    private static function lastLineOf(string $output): string
    {
        $lines = array_values(array_filter(array_map(trim(...), explode("\n", $output)), fn (string $line) => $line !== ''));

        if ($lines === []) {
            return 'The agent stopped without saying why.';
        }

        return $lines[count($lines) - 1];
    }

    private static function mountDigestOf(ProjectMountConfiguration $project): string
    {
        return $project->mountDigest();
    }

    /**
     * Whether the turn claimed preparation but has yet to confirm starting.
     */
    private static function isStarting(SessionTurn $turn): bool
    {
        return $turn->launch_claimed_at !== null && $turn->status === SessionTurnStatus::Reserved;
    }
}
