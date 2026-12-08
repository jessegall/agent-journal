<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Agents\Models\AgentSession;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\RoutineRecord;
use App\Docker\Dtos\ContainerStart;
use App\Drivers\AgentContainerLabel;
use App\Drivers\Routines\Concerns\MountsAgentWorkspace;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\Data\StoredContainerStart;
use App\Projects\Project\ProjectService;
use App\Settings\Contracts\SettingsRepository;
use App\Settings\CoreSettingCatalogue;
use PhpOption\Option;

final readonly class WorkContainerPreparation
{
    use MountsAgentWorkspace;

    /**
     * What a work container runs: nothing but waiting, so the processes started in it keep a container to live in.
     */
    private const array WAITING_COMMAND = [
        'sleep',
        'infinity',
    ];

    public function __construct(
        private TurnContainerPreparation $drivers,
        private ProjectService $projects,
        private SettingsRepository $settings,
        private CoreSettingCatalogue $declarations,
    ) {}

    /**
     * The name of the session's one work container.
     */
    public static function workContainerName(AgentSession $session): string
    {
        return "journal-work-{$session->id}";
    }

    /**
     * @return Option<AgentSession>
     */
    public function read(SessionInput $input): Option
    {
        $reader = RoutineRecord::reader(ReadWorkSession::class, $input);

        return $reader->read();
    }

    public function session(SessionInput $input): AgentSession
    {
        return $this->read($input)->getOrThrow(RoutineActionFailed::withCode('session_unavailable'));
    }

    /**
     * How the session's work container starts: the driver's image waiting, with the agent's home, the session's
     * temporary folder and its projects mounted, and no account login.
     */
    public function describe(AgentSession $session): ContainerStart
    {
        $driver = $this->drivers->driver($session);
        $projects = $this->projects->mountsOf($session);

        $mounts = [
            $this->homeOf($driver, $session->agent_id),
            $this->temporaryOf($session->id),
            ...$this->workspaceMountsOf($projects, $session->id),
        ];

        $labels = [
            AgentContainerLabel::SESSION_LABEL => $session->id,
            AgentContainerLabel::WORK_LABEL => $session->id,
        ];

        $image = $driver->name();
        $workContainerName = self::workContainerName($session);
        $workingFolder = $this->workingFolderOf($projects);

        return new ContainerStart(
            $image,
            $workContainerName,
            self::WAITING_COMMAND,
            mounts: $mounts,
            labels: $labels,
            workingFolder: $workingFolder,
            limit: $this->limit(),
        );
    }

    public function authorize(StoredContainerStart $stored, SessionInput $input): ContainerStart
    {
        $session = $this->session($input);
        $current = $this->describe($session);

        if ($this->hasUnusableStart($session, $stored, $current)) {
            throw RoutineActionFailed::withCode('work_container_plan_changed');
        }

        return $current;
    }

    private function hasUnusableStart(
        AgentSession $session,
        StoredContainerStart $stored,
        ContainerStart $current,
    ): bool {
        return ! $session->isTakingTurns() || $stored->digest() !== $current->digest();
    }
}
