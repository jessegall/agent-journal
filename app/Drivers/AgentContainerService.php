<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Docker\Contracts\DockerService as Docker;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\Dtos\AgentRun;
use App\Drivers\Dtos\RunExit;
use App\Projects\Dtos\ProjectMounts;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Project\ProjectService;
use App\Sessions\Data\ExecutionPolicy;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionTokenService;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Place;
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
     * The home folder of the agent's user in every agent image.
     */
    private const string HOME = '/home/agent';

    public function __construct(
        private Docker $docker,
        private AgentImageService $images,
        private SessionTokenService $tokens,
        private ProjectService $projects,
        private Files $files,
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
     */
    public function run(ContainerDriver $driver, AgentSession $session, SessionTurn $turn): string
    {
        $fence = FilePath::in(Place::Project, 'project-exports/start.lock');
        $container = $this->files->sharedLocked($fence, fn () => $this->containerOf($driver, $session, $turn));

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

        $exitCode = $this->docker->exitCodeOf($turn->container_id);

        if ($exitCode === null) {
            return None::create();
        }

        if ($exitCode === 0) {
            return Some::create(RunExit::clean());
        }

        $output = $this->docker->outputOf($turn->container_id);

        $failure = self::lastLineOf($output);

        return Some::create(RunExit::failed($failure));
    }

    /**
     * Stops the session's container, when it has one.
     */
    public function stop(AgentSession $session): void
    {
        $turn = SessionTurn::findLiveOf($session->id);

        if ($turn !== null && $turn->launch_claimed_at !== null && $turn->container_id === null) {
            $found = $this->docker->inspectNamed($turn->container_name);

            if ($found !== null && $found->hasLabel(self::TURN_LABEL, $turn->id)) {
                $this->docker->stopContainer($found->id);
            }
        }

        if ($session->container_id !== null) {
            $this->docker->stopContainer($session->container_id);
        }
    }

    /**
     * Kills the turn's container at once; a turn that started none has no run to end.
     */
    public function endRun(SessionTurn $turn): void
    {
        if ($turn->container_id !== null) {
            $this->docker->killContainer($turn->container_id);
        }
    }

    /**
     * Builds the driver's image when it changed, and starts the agent's container under the turn's name, labelled with the
     * turn and its session so the container is found by them again; it starts in the first project's folder, or in
     * scratch when the session has no project.
     *
     * @param  list<ProjectMounts>  $projects  the project it starts in first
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

    public function startDigest(ContainerDriver $driver, AgentSession $session, SessionTurn $turn): string
    {
        $fence = FilePath::in(Place::Project, 'project-exports/start.lock');

        return $this->files->sharedLocked($fence, fn () => $this->plannedStart($driver, $session, $turn, '')->digest());
    }

    /** @param list<ProjectMounts> $projects */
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
            $this->homeOf($driver, $run),
            $this->credentialsOf($driver, $run),
            $this->accountOf($run),
            $this->skillsOf($driver, $run),
            ...$this->workspaceMountsOf($projects, $run),
        ];

        $workingFolder = ($projects[0] ?? null)?->workingFolder() ?? ExecutionPolicy::SCRATCH_FOLDER;
        $labels = [self::TURN_LABEL => $turnId, self::SESSION_LABEL => $run->session];

        if ($projects !== []) {
            $placements = array_map(fn (ProjectMounts $project): string => $project->placementDigest(), $projects);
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
     * conversation; a volume per driver is filled from that driver's own image, so a switched driver owns its home.
     */
    private function homeOf(ContainerDriver $driver, AgentRun $run): Mount
    {
        return new Mount("journal-agent-home-{$run->agent}-{$driver->key()}", self::HOME, false);
    }

    /**
     * Every project's mounts, or the session's scratch folder when it has no project.
     *
     * @param  list<ProjectMounts>  $projects
     * @return list<Mount>
     */
    private function workspaceMountsOf(array $projects, AgentRun $run): array
    {
        if ($projects === []) {
            return [$this->scratchOf($run)];
        }

        return array_merge(...array_map(fn (ProjectMounts $project) => $project->mounts(), $projects));
    }

    /**
     * The scratch folder a session in no project works in, a volume of its own session that outlives each run.
     */
    private function scratchOf(AgentRun $run): Mount
    {
        return new Mount("journal-scratch-{$run->session}", ExecutionPolicy::SCRATCH_FOLDER, false);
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
        if (! $found->hasLabel(self::TURN_LABEL, $turn->id)
            || ! $found->hasLabel(self::SESSION_LABEL, $session->id)) {
            throw StartRefused::foreignContainer($turn->container_name);
        }

        $digest = $turn->container_start_digest;

        if ($digest === null || ! $found->matchesStart($digest)) {
            $this->refuseChanged($found, $turn);
        }

        if ($found->state->isCreatedOnly()) {
            try {
                $current = $this->plannedStart($driver, $session, $turn, '')->digest();
            } catch (ProjectFolderRefused $refusal) {
                $this->docker->removeContainer($found->id);

                throw $refusal;
            }

            if ($current !== $digest) {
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
     * A new container for the turn: the first run of a session starts its conversation; every later run continues it
     * with a fresh token, so only the current run's hooks reach the journal.
     */
    private function newRun(ContainerDriver $driver, AgentSession $session, SessionTurn $turn): Container
    {
        $plan = $this->plannedStart($driver, $session, $turn, '');
        $turn->assertContainerStart($plan->digest());

        $image = $this->images->prepare($driver);
        $this->docker->buildImage($image);

        $token = $this->tokens->tokenForTurn($turn);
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
}
