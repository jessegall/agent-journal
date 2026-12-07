<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Agents\Models\AgentSession;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\RoutineRecord;
use App\Docker\Dtos\ContainerStart;
use App\Drivers\AgentContainerService;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\Data\StoredContainerStart;
use PhpOption\Option;

final readonly class WorkContainerPreparation
{
    public function __construct(
        private AgentContainerService $containers,
        private TurnContainerPreparation $drivers,
    ) {}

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

    public function describe(AgentSession $session): ContainerStart
    {
        return $this->containers->routineWorkStart($this->drivers->driver($session), $session);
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
        \App\Agents\Models\AgentSession $session,
        \App\Drivers\Routines\Data\StoredContainerStart $stored,
        \App\Docker\Dtos\ContainerStart $current,
    ): bool
    {
        return ! $session->isTakingTurns() || $stored->digest() !== $current->digest();
    }
}
