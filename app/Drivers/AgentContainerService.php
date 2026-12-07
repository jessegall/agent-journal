<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Agents\Models\AgentSession;
use App\Docker\Contracts\DockerApi;
use App\Docker\Data\ContainerLimit;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\Dtos\AgentRun;
use App\Drivers\Dtos\RunExit;
use App\Projects\Dtos\ProjectMountConfiguration;
use App\Projects\Project\ProjectService;
use App\Sessions\Data\ExecutionPolicy;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;
use App\Settings\Contracts\SettingsRepository;
use App\Settings\CoreSettingCatalogue;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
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

        // ----------[ Dependencies ]----------

        private DockerApi $docker,
        private SettingsRepository $settings,
        private CoreSettingCatalogue $declarations,
        private ProjectService $projects,
        private FileService $files,
        private SessionDriverLock $locks,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
        #[Config('journal.accounts.root')]
        private string $accounts,
        #[Config('journal.accounts.session_skills_root')]
        private string $sessionSkills,

    ) {}

    /**
     * How the turn's container ended: cleanly on exit code 0, else failed with the last line it printed; none while it
     * runs or before it ran.
     *
     * @return Option<RunExit>
     */
    public function exitOf(SessionTurn $turn): Option
    {
        $containerId = $turn->container_id;

        if ($containerId === null) {
            return None::create();
        }

        $exitCode = $this->docker->inspectContainer($containerId)->state->endedExitCode();

        if ($exitCode->isEmpty()) {
            return None::create();
        }

        $code = $exitCode->get();

        return $this->exitWithCode($containerId, $code);
    }

    /**
     * Stops the session's container, when it has one.
     */
    public function stop(AgentSession $session): void
    {
        $live = Option::fromValue($session->liveTurn);
        $starting = $live->filter(self::isStarting(...));

        $this->stopStartingContainer($session, $starting);

        if ($session->container_id !== null) {
            $this->docker->stopContainer($session->container_id);
        }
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

        if ($this->isRunningContainer($found)) {
            $this->locks->assertHeld($turn->session_id);
            $this->docker->killContainer($found->id);
        }
    }

    private function findOwnedTurn(SessionTurn $turn): ContainerInspection|null
    {
        $found = $this->docker->findContainer($turn->container_id ?? $turn->container_name);

        if ($this->hasNoTurnContainer($found, $turn)) {
            return null;
        }

        return $found;
    }

    /**
     * @param  list<ProjectMountConfiguration>  $projects
     */
    public function describeStart(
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
            AgentContainerLabel::TURN_LABEL => $turnId,
            AgentContainerLabel::SESSION_LABEL => $run->session,
        ];

        if ($this->hasProjects($projects)) {
            $placements = array_map(self::mountDigestOf(...), $projects);
            $labels['journal.placement'] = hash('sha256', implode(':', $placements));
        }

        return new ContainerStart(
            $driver->name(),
            $name,
            $command,
            ['JOURNAL_URL' => AgentContainerAddress::JOURNAL_URL, 'JOURNAL_TOKEN' => $journalToken],
            [AgentContainerAddress::JOURNAL_HOST => $this->journalAddress],
            $mounts,
            $labels,
            $workingFolder,
            $this->limit(),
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
        if (! $this->hasProjects($projects)) {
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

        return $this->describeStart($driver, $run, $turn->id, $turn->container_name, $token, $projects);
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
            AgentContainerLabel::SESSION_LABEL => $session->id,
            AgentContainerLabel::WORK_LABEL => $session->id,
        ];

        return new ContainerStart(
            $driver->name(),
            $name,
            self::WAITING_COMMAND,
            mounts: $mounts,
            labels: $labels,
            workingFolder: $workingFolder,
            limit: $this->limit(),
        );
    }

    private function limit(): ContainerLimit
    {
        $resources = $this->declarations->resources;

        $cpu = $this->settings->decimal($resources->agentCpu);
        $memory = $this->settings->integer($resources->agentMemory);

        return ContainerLimit::of((float) $cpu->text, $memory);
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

        if (! self::hasLogLines($lines)) {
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

    /** @return Option<RunExit> */
    private function exitWithCode(string $containerId, int $code): Option
    {
        if ($this->isSuccessExitCode($code)) {
            $clean = RunExit::clean();

            return Some::create($clean);
        }

        $output = $this->docker->containerLogs($containerId);

        $failure = self::lastLineOf($output);

        $exit = RunExit::failed($failure);

        return Some::create($exit);
    }

    /** @param Option<SessionTurn> $starting */
    private function stopStartingContainer(AgentSession $session, Option $starting): void
    {
        if ($starting->isDefined()) {
            $turn = $starting->get();
            $found = $this->findOwnedTurn($turn);

            if ($this->isRunningContainer($found)) {
                $this->locks->assertHeld($session->id);
                $this->docker->stopContainer($found->id);
            }
        }
    }

    /**
     * @param  array<array-key, mixed>  $projects
     *
     * @phpstan-assert-if-true !array{} $projects
     */
    private function hasProjects(array $projects): bool
    {
        return $projects !== [];
    }

    /** @phpstan-assert-if-true !array{} $lines */
    private static function hasLogLines(mixed $lines): bool
    {
        return ! ($lines === []);
    }

    /** @phpstan-assert-if-true !=null $found */
    private function isRunningContainer(\App\Docker\Dtos\ContainerInspection|null $found = null): bool
    {
        return $found !== null && $found->isRunning();
    }

    /** @phpstan-assert-if-false !=null $found */
    private function hasNoTurnContainer(
        \App\Docker\Dtos\ContainerInspection|null $found,
        \App\Sessions\Models\SessionTurn $turn,
    ): bool
    {
        return $found === null || ! AgentContainerLabel::belongsToTurn($found, $turn);
    }

    private function isSuccessExitCode(int $code): bool
    {
        return $code === 0;
    }
}
