<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Docker\Contracts\DockerService as Docker;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\ContainerSummary;
use App\Docker\Dtos\Mount;
use App\Docker\Exceptions\ImageBuildFailed;
use App\Docker\Exceptions\MountsRefused;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\Dtos\AgentRun;
use App\Drivers\Dtos\RunExit;
use App\Projects\Concerns\ResolvesProjectMounts;
use App\Projects\Dtos\ProjectMountConfiguration;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Project\ProjectExportCatalogue;
use App\Sessions\Data\ExecutionPolicy;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Resources\SessionTurnResource;
use App\Sessions\TurnTokenFactory;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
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
    use ResolvesProjectMounts;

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
        private Docker $docker,
        private AgentImageService $images,
        private TurnTokenFactory $tokens,
        private ProjectExportCatalogue $exports,
        private FileService $files,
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
    public function run(ContainerDriver $driver, AgentSession $session, SessionTurn $turn): string
    {
        $exportLock = FilePath::in(RootFolder::Project, 'project-exports/start.lock');
        $container = $this->files->sharedLocked($exportLock, fn () => $this->containerOf($driver, $session, $turn));

        return $container->id;
    }

    /**
     * How the turn's container ended: cleanly on exit code 0, else failed with the last line it printed; none while it
     * runs or before it ran.
     *
     * @return Option<RunExit>
     */
    public function exitOf(SessionTurnResource $turn): Option
    {
        if ($turn->containerId === null) {
            return None::create();
        }

        $exitCode = $this->docker->exitCodeOf($turn->containerId);

        if ($exitCode === null) {
            return None::create();
        }

        $exit = $this->exitWith($turn->containerId, $exitCode);

        return Some::create($exit);
    }

    /**
     * How a container that exited with the code ended: cleanly, or failed with the last line it wrote.
     */
    private function exitWith(string $containerId, int $code): RunExit
    {
        $isClean = $code === 0;

        if ($isClean) {
            return RunExit::clean();
        }

        $output = $this->docker->outputOf($containerId);

        return RunExit::failed(self::lastLineOf($output));
    }

    /**
     * Stops the session's container, when it has one.
     */
    public function stop(AgentSession $session): void
    {
        $this->stopStartingTurn($session);

        if ($session->container_id !== null) {
            $this->docker->stopContainer($session->container_id);
        }
    }

    /**
     * Stops the container of a turn that claimed its start but has no container recorded yet.
     */
    private function stopStartingTurn(AgentSession $session): void
    {
        $live = Option::fromValue($session->liveTurn);
        $starting = $live->filter(self::isStartingWithoutContainer(...));

        if (! $starting->isDefined()) {
            return;
        }

        $turn = $starting->get();
        $found = $this->docker->inspectNamed($turn->container_name);
        $isTurnContainer = $found !== null && $found->hasLabel(self::TURN_LABEL, $turn->id);

        if ($isTurnContainer) {
            $this->docker->stopContainer($found->id);
        }
    }

    /**
     * The container the session's watched processes run in, beside its turns: the driver's image with the agent's home
     * and the session's projects mounted, holding no token and waiting until the session ends, so a process outlives
     * the turn that started it. One left running is used again; one that stopped is replaced.
     */
    public function workContainerOf(ContainerDriver $driver, AgentSession $session): Container
    {
        $name = self::workContainerName($session);
        $found = $this->docker->inspectNamed($name);

        $isRunning = $found !== null && $this->docker->isRunning($found->id);

        if ($isRunning) {
            return new Container($found->id, $name);
        }

        if ($found !== null) {
            $this->docker->removeContainer($found->id);
        }

        return $this->startWorkContainer($driver, $session, $name);
    }

    /**
     * Builds the driver's image and starts the session's work container under the name.
     */
    private function startWorkContainer(ContainerDriver $driver, AgentSession $session, string $name): Container
    {
        $image = $this->images->prepare($driver);
        $this->docker->buildImage($image);
        $start = $this->workStartOf($driver, $session, $name);

        return $this->docker->startContainer($start);
    }

    /**
     * Stops and removes the session's work container, with every watched process still running in it, when it has one.
     */
    public function endWork(AgentSession $session): void
    {
        if (! $session->hasRunInContainer()) {
            return;
        }

        $found = $this->docker->inspectNamed(self::workContainerName($session));

        $isWorkContainer = $found !== null && $found->hasLabel(self::WORK_LABEL, $session->id);

        if (! $isWorkContainer) {
            return;
        }

        $this->docker->removeContainer($found->id);
    }

    /**
     * The agent containers made before the time, each container's id with the session it was started for.
     *
     * @return array<string, string>
     */
    public function agentContainersMadeBefore(CarbonImmutable $time): array
    {
        $madeBefore = $time->getTimestamp();
        $sessions = [];

        foreach ($this->docker->containers() as $container) {
            if (self::isAgentContainerMadeBefore($container, $madeBefore)) {
                $sessions[$container->id] = $container->labels[self::SESSION_LABEL];
            }
        }

        return $sessions;
    }

    /**
     * Kills the turn's container at once; a turn that started none has no run to end.
     */
    public function endRun(SessionTurnResource $turn): void
    {
        if ($turn->containerId !== null) {
            $this->docker->killContainer($turn->containerId);
        }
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

        return $this->docker->startContainer($start);
    }

    /**
     * The digest of the start a turn's container gets with these project mounts, under the shared lock of the exports.
     *
     * @param  list<ProjectMountConfiguration>  $projects
     */
    public function startDigestOf(
        ContainerDriver $driver,
        AgentRun $run,
        string $turnId,
        string $containerName,
        array $projects,
    ): string {
        $exportLock = FilePath::in(RootFolder::Project, 'project-exports/start.lock');

        return $this->files->sharedLocked(
            $exportLock,
            fn () => $this->startOf($driver, $run, $turnId, $containerName, '', $projects)->digest(),
        );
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

        $hasProjects = $projects !== [];

        if ($hasProjects) {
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
        $hasProjects = $projects !== [];

        if (! $hasProjects) {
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

    /**
     * The turn's container: the one an earlier try left under its name, else a new one.
     *
     * @throws StartRefused when the container under the turn's name belongs to something else
     */
    private function containerOf(ContainerDriver $driver, AgentSession $session, SessionTurn $turn): Container
    {
        $found = $this->docker->inspectNamed($turn->container_name);

        if ($found === null) {
            return $this->newRun($driver, $session, $turn);
        }

        return $this->adopted($found, $driver, $session, $turn);
    }

    /**
     * @throws StartRefused when the container under the turn's name belongs to something else
     */
    private function adopted(
        ContainerInspection $found,
        ContainerDriver $driver,
        AgentSession $session,
        SessionTurn $turn,
    ): Container {
        $isTurnContainer = $found->hasLabel(self::TURN_LABEL, $turn->id)
            && $found->hasLabel(self::SESSION_LABEL, $session->id);

        if (! $isTurnContainer) {
            throw StartRefused::foreignContainer($turn->container_name);
        }

        $digest = $turn->container_start_digest;

        $isSameStart = $digest !== null && $found->matchesStart($digest);

        if (! $isSameStart) {
            $this->refuseChanged($found, $turn);
        }

        if ($found->state->isCreatedOnly()) {
            try {
                $current = $this->plannedStart($driver, $session, $turn, '')->digest();
            } catch (ProjectFolderRefused $refusal) {
                $this->docker->removeContainer($found->id);

                throw $refusal;
            }

            $isChanged = $current !== $digest;

            if ($isChanged) {
                $this->refuseChanged($found, $turn);
            }

            $this->docker->startCreated($found->id);
        }

        $containerName = $turn->asResource()->containerName;

        return new Container($found->id, $containerName);
    }

    private function refuseChanged(ContainerInspection $found, SessionTurn $turn): never
    {
        if ($found->state->isCreatedOnly()) {
            $this->docker->removeContainer($found->id);
        } else {
            $this->docker->stopContainer($found->id);
        }

        throw StartRefused::changedContainer($turn->container_name);
    }

    /**
     * A new container for the turn: the first run of a session starts its native session; every later run continues it
     * with a fresh token, so only the current run's hooks reach the journal.
     */
    private function newRun(ContainerDriver $driver, AgentSession $session, SessionTurn $turn): Container
    {
        $plan = $this->plannedStart($driver, $session, $turn, '');
        $turn->assertContainerStart($plan->digest());

        $image = $this->images->prepare($driver);
        $this->docker->buildImage($image);

        $token = $this->tokens->make($turn->asResource());
        $start = $plan->withEnvironmentEntry('JOURNAL_TOKEN', $token);

        return $this->docker->startContainer($start);
    }

    private function plannedStart(
        ContainerDriver $driver,
        AgentSession $session,
        SessionTurn $turn,
        #[SensitiveParameter]
        string $token,
    ): ContainerStart {
        $run = $session->runFor($turn);
        $projects = $this->projectMountsOf($session);

        return $this->startOf($driver, $run, $turn->id, $turn->container_name, $token, $projects);
    }

    private static function workContainerName(AgentSession $session): string
    {
        return "journal-work-{$session->id}";
    }

    private function workStartOf(ContainerDriver $driver, AgentSession $session, string $name): ContainerStart
    {
        $projects = $this->projectMountsOf($session);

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

        $hasLines = $lines !== [];

        if (! $hasLines) {
            return 'The agent stopped without saying why.';
        }

        return $lines[count($lines) - 1];
    }

    private static function isAgentContainerMadeBefore(ContainerSummary $container, int $before): bool
    {
        $isAgentContainer = array_key_exists(self::SESSION_LABEL, $container->labels);

        return $isAgentContainer && $container->created <= $before;
    }

    private static function mountDigestOf(ProjectMountConfiguration $project): string
    {
        return $project->mountDigest();
    }

    /**
     * Whether the turn claimed its start but has no container recorded yet.
     */
    private static function isStartingWithoutContainer(SessionTurn $turn): bool
    {
        return $turn->launch_claimed_at !== null && $turn->container_id === null;
    }
}
