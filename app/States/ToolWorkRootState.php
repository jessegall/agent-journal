<?php

declare(strict_types=1);

namespace App\States;

use App\Processes\Events\ProcessOutputMoved;
use App\Processes\Models\ProcessRun;
use App\Skills\Events\SkillReadAsked;
use App\States\Attributes\StateType;
use App\States\StartPayloads\OutputStart;
use App\States\StartPayloads\SessionStart;
use Generator;

#[StateType('core.tools.root', schemaVersion: 1)]
final class ToolWorkRootState extends SessionRootState
{
    /** @return Generator<int, AgentState> */
    public function onSkillReadAsked(SkillReadAsked $event): Generator
    {
        if ($event->sessionId === $this->target->sessionId) {
            $reading = new ReadSkillState(new SessionStart($this->target));
            $reading->onSkillReadAsked($event);

            yield $reading;
        }
    }

    /** @return Generator<int, AgentState> */
    public function onProcessOutputMoved(ProcessOutputMoved $event): Generator
    {
        $run = ProcessRun::findForAnyActor($event->runId);
        $owner = $run->owningActor();

        if ($owner->isAgentOf($this->target->agentId)) {
            yield new OutputState(new OutputStart($event->runId, $owner->id, $event->number));
        }
    }
}
