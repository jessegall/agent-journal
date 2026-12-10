<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Agents\Inputs\SkillLoaded;
use App\Deprecated\Processes\Events\ProcessOutputNumbered;
use App\Deprecated\Processes\Events\UnknownShellCommandAdmitted;
use App\Deprecated\Skills\Commands\RecordSkillRead\RecordSkillReadCommand;
use App\Deprecated\Skills\Events\SkillReadRequested;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\StartPayloads\ClassifyStart;
use App\Deprecated\States\StartPayloads\OutputStart;
use App\Deprecated\States\StartPayloads\SessionStart;
use Generator;
use App\Deprecated\States\SessionRootState;
use App\Deprecated\States\ReadSkillState;
use App\Deprecated\States\ClassifyShellCommandState;
use App\Deprecated\States\OutputState;

/**
 * @deprecated
 */
#[StateType('core.tools.root', schemaVersion: 1)]
final class ToolWorkRootState extends SessionRootState
{
    private const int REMEMBERED_REQUEST_LIMIT = 50;

    /**
     * @var list<string>
     */
    private array $skillReadRequestIds = [];

    // ----------[ Hooks ]----------

    /**
     * The agent loaded a skill whole, asked to or not: the read is recorded in its own name, which takes an asked skill
     * off its list and lets the activity marks show it.
     *
     * @return Generator<int, RecordSkillReadCommand|StateReplyDecision>
     */
    public function onSkillLoaded(SkillLoaded $input): Generator
    {
        yield new RecordSkillReadCommand(
            $this->target->sessionId,
            skillKey: $input->skillKey,
            evidence: $input->evidence,
            address: null,
        );
        yield StateReplyDecision::delegate();
    }

    // ----------[ Events ]----------

    /**
     * @return Generator<int, AgentState>
     */
    public function onSkillReadRequested(SkillReadRequested $event): Generator
    {
        if (! $this->isNewSkillRead($event->sessionId, $event->requestId)) {
            return;
        }

        $this->skillReadRequestIds = array_slice(
            [...$this->skillReadRequestIds, $event->requestId],
            -self::REMEMBERED_REQUEST_LIMIT,
        );

        $reading = new ReadSkillState(new SessionStart($this->target));
        $reading->onSkillReadRequested($event);

        yield $reading;
    }

    private function isNewSkillRead(string $sessionId, string $requestId): bool
    {
        return $sessionId === $this->target->sessionId && ! in_array($requestId, $this->skillReadRequestIds, true);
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

    /**
     * @return Generator<int, AgentState>
     */
    public function onProcessOutputNumbered(ProcessOutputNumbered $event): Generator
    {
        if ($event->owner->isAgentOf($this->target->agentId)) {
            yield new OutputState(new OutputStart($event->runId, $event->owner->id, $event->number));
        }
    }
}
