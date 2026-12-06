<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Agents\Models\AgentSession;
use App\Bus\Routines\RoutineAdmission;
use App\Bus\Routines\RoutineQueue;
use App\Bus\Routines\RoutineWriter;
use App\Drivers\Routines\Data\TurnInput;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionDriverLock;

final readonly class SubmitAgentContainerRoutine
{
    public function __construct(
        private SessionDriverLock $locks,
        private RoutineQueue $queue,
        private RoutineWriter $writer,
        private RoutineAdmission $admission,
    ) {}

    public function queueTurn(AgentSession $session, SessionTurn $turn): bool
    {
        if (! $this->queue->isEnabled()) {
            return false;
        }

        $this->locks->assertHeld($session->id);
        $input = TurnInput::from(['sessionId' => $session->id, 'turnId' => $turn->id]);
        $type = AgentContainerRoutine::type();
        $this->writer->write(fn () => $this->admission->submit($type, $input->turnId, $input));

        return true;
    }
}
