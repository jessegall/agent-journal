<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Agents\Models\AgentSession;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\RoutineRecord;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Drivers\AgentContainerAddress;
use App\Drivers\AgentContainerLabel;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\DriverService;
use App\Drivers\Dtos\AgentRun;
use App\Drivers\Routines\Concerns\MountsAgentWorkspace;
use App\Drivers\Routines\Data\ContainerCredential;
use App\Drivers\Routines\Data\StoredContainerStart;
use App\Drivers\Routines\Data\TurnInput;
use App\Projects\Dtos\ProjectMountConfiguration;
use App\Projects\Project\ProjectService;
use App\Sessions\Models\SessionTurn;
use App\Settings\Contracts\SettingsRepository;
use App\Settings\CoreSettingCatalogue;
use Illuminate\Container\Attributes\Config;
use SensitiveParameter;

final readonly class TurnContainerPreparation
{
    public const string TOKEN_PURPOSE = 'journal-turn-token';

    use MountsAgentWorkspace;

    public function __construct(
        private DriverService $drivers,
        private ProjectService $projects,
        private SettingsRepository $settings,
        private CoreSettingCatalogue $declarations,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
        #[Config('journal.accounts.root')]
        private string $accounts,
        #[Config('journal.accounts.session_skills_root')]
        private string $sessionSkills,
    ) {}

    public function read(TurnInput $input): ReadTurnContainerStart
    {
        return RoutineRecord::reader(ReadTurnContainerStart::class, $input);
    }

    public function driver(AgentSession $session): ContainerDriver
    {
        $driver = $this->drivers->get($session->driver_key);

        if (! $this->isContainerDriver($driver)) {
            throw RoutineActionFailed::withCode('container_driver_unavailable');
        }

        return $driver;
    }

    /**
     * How the turn's container starts: the driver's command for the turn's prompt, in the session's model and account,
     * with no journal token yet; the token is put in just before the start is sent.
     */
    public function start(AgentSession $session, SessionTurn $turn): ContainerStart
    {
        $sessionResource = $session->asResource();
        $continues = $session->container_id !== null;

        $run = new AgentRun(
            $sessionResource->model,
            $sessionResource->effort,
            $turn->asResource()->prompt,
            $turn->credential_folder ?? $sessionResource->accountId,
            $sessionResource->agentId,
            $continues,
            $sessionResource->id,
        );

        $projects = $this->projects->mountsOf($session);

        return $this->describeStart($this->driver($session), $run, $turn->id, $turn->container_name, '', $projects);
    }

    /**
     * A run of the agent in a container of its driver's image: the driver's command, the agent's home, its account's
     * login and its session's skills mounted read-only where the driver reads them, and the journal's address.
     *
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
        $mounts = [
            $this->homeOf($driver, $run->agent),
            $this->credentialsOf($driver, $run),
            new Mount("{$this->accounts}/{$run->account}", ContainerDriver::ACCOUNT_FOLDER, true),
            new Mount("{$this->sessionSkills}/{$run->session}", $driver->skillsFolder(), true),
            $this->temporaryOf($run->session),
            ...$this->workspaceMountsOf($projects, $run->session),
        ];

        $image = $driver->name();
        $command = $driver->command($run);
        $labels = self::labelsOf($turnId, $run->session, $projects);
        $workingFolder = $this->workingFolderOf($projects);

        return new ContainerStart(
            $image,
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

    public function store(ContainerStart $start, SessionTurn $turn): StoredContainerStart
    {
        $credential = new ContainerCredential(self::TOKEN_PURPOSE, $turn->session_id, $turn->id);

        return StoredContainerStart::fromTransport($start, $credential);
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
     * The turn's and session's labels, and a digest of where the projects are placed when it has any.
     *
     * @param  list<ProjectMountConfiguration>  $projects
     * @return array<string, string>
     */
    private static function labelsOf(string $turnId, string $sessionId, array $projects): array
    {
        $labels = [
            AgentContainerLabel::TURN_LABEL => $turnId,
            AgentContainerLabel::SESSION_LABEL => $sessionId,
        ];

        $hasProjects = $projects !== [];

        if ($hasProjects) {
            $placements = array_map(self::mountDigestOf(...), $projects);
            $labels['journal.placement'] = hash('sha256', implode(':', $placements));
        }

        return $labels;
    }

    private static function mountDigestOf(ProjectMountConfiguration $project): string
    {
        return $project->mountDigest();
    }

    /** @phpstan-assert-if-true ContainerDriver $driver */
    private function isContainerDriver(AgentDriver $driver): bool
    {
        return $driver instanceof ContainerDriver;
    }
}
