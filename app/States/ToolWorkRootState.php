<?php

declare(strict_types=1);

namespace App\States;

use App\Processes\Events\ProcessOutputMoved;
use App\Processes\Events\UnknownShellCommandAdmitted;
use App\Processes\Models\ProcessRun;
use App\Skills\Events\SkillReadAsked;
use App\States\Attributes\StateType;
use App\States\StartPayloads\ClassifyStart;
use App\States\StartPayloads\OutputStart;
use App\States\StartPayloads\SessionStart;
use Generator;

#[StateType('core.tools.root', schemaVersion: 1)]
final class ToolWorkRootState extends SessionRootState
{
    private const int REMEMBERED_REQUEST_LIMIT = 50;

    /** @var list<string> */
    private array $skillReadRequestIds = [];

    /** @return Generator<int, AgentState> */
    public function onSkillReadAsked(SkillReadAsked $event): Generator
    {
        if ($event->sessionId !== $this->target->sessionId
            || in_array($event->askId, $this->skillReadRequestIds, true)) {
            return;
        }

        $this->skillReadRequestIds = array_slice(
            [...$this->skillReadRequestIds, $event->askId],
            -self::REMEMBERED_REQUEST_LIMIT,
        );
        $reading = new ReadSkillState(new SessionStart($this->target));
        $reading->onSkillReadAsked($event);

        yield $reading;
    }

    /**
     * The agent ran programs no rule knows: it is held to classify them; a classify state already on the stack takes
     * them in itself.
     *
     * @return Generator<int, AgentState>
     */
    public function onUnknownShellCommandAdmitted(UnknownShellCommandAdmitted $event): Generator
    {
        if ($event->owner->isAgentOf($this->target->agentId)) {
            yield new ClassifyShellCommandState(new ClassifyStart($this->target->agentId, $event->programs));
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
