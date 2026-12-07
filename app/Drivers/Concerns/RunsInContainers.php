<?php

declare(strict_types=1);

namespace App\Drivers\Concerns;

use App\Agents\Models\AgentSession;
use App\Bus\Routines\Exceptions\RoutineActionWaiting;
use App\Drivers\AgentContainerService;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Contracts\RoutineContainerDriver;
use App\Drivers\Dtos\RunExit;
use App\Drivers\Enums\AgentContainerAccess;
use App\Drivers\Enums\WorkAdmission;
use App\Drivers\Routines\SubmitAgentContainerRoutine;
use App\Sessions\Models\SessionTurn;
use PhpOption\Option;

/**
 * A driver whose turns the journal runs, each in a container of its image.
 *
 * @phpstan-require-implements AgentDriver
 * @phpstan-require-implements RoutineContainerDriver
 */
trait RunsInContainers
{
    use ChecksOfferedSettings;

    public function __construct(
        private readonly AgentContainerService $containers,
        private readonly SubmitAgentContainerRoutine $routines,
    ) {}

    public function assertStartableByJournal(): void {}

    public function assertChangeableByJournal(): void {}

    public function workAdmission(): WorkAdmission
    {
        return WorkAdmission::RunByJournal;
    }

    public function queueTurn(AgentSession $session, SessionTurn $turn): bool
    {
        return $this->routines->queueTurn($session, $turn);
    }

    public function start(AgentSession $session, SessionTurn $turn, AgentContainerAccess $access): string
    {
        $this->queueTurn($session, $turn);

        return $turn->container_id ?? throw RoutineActionWaiting::forRun($turn->id);
    }

    public function startDigest(AgentSession $session, SessionTurn $turn): string
    {
        $start = $this->containers->routineStart($this, $session, $turn);

        return $start->digest();
    }

    /**
     * @return Option<RunExit>
     */
    public function exitOf(SessionTurn $turn): Option
    {
        return $this->containers->exitOf($turn);
    }

    public function stop(AgentSession $session): void
    {
        $this->containers->stop($session);
    }

    public function endRun(SessionTurn $turn): void
    {
        $this->containers->endRun($turn);
    }
}
