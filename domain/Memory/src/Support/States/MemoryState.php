<?php

declare(strict_types=1);

namespace Domain\Memory\Support\States;

use App\Agents\Data\AgentText;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\BaseState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueState;
use App\States\Decisions\ContextLine;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;
use App\Support\ActorReference;
use App\Support\Inputs\ContextCompacted;
use App\Support\Inputs\SessionStarted;
use Domain\Memory\Models\Memory;
use Generator;

/**
 * The agent's memories, right above the root of every stack: at the very first session start and after each
 * compaction it notifies them heaviest first, as optional lines the context leaves out when it has no room for them.
 */
#[StateType('memory.memories', schemaVersion: 1)]
final class MemoryState extends AgentState implements BaseState, SubjectState, UniqueState
{
    private readonly string $agentId;

    private readonly string $sessionId;

    public function __construct(SessionStart $start)
    {
        $this->agentId = $start->target->agentId;
        $this->sessionId = $start->target->sessionId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    // ----------[ Hooks ]----------

    /**
     * @return Generator<int, ContextLine>
     */
    public function onSessionStarted(SessionStarted $input): Generator
    {
        return $this->memoryLines();
    }

    /**
     * @return Generator<int, ContextLine>
     */
    public function onContextCompacted(ContextCompacted $input): Generator
    {
        return $this->memoryLines();
    }

    // ----------[ Internals ]----------

    /**
     * @return Generator<int, ContextLine>
     */
    private function memoryLines(): Generator
    {
        foreach (Memory::resolveTextsOf(ActorReference::forAgent($this->agentId)) as $text) {
            yield new ContextLine(AgentText::of('memory.reminder', ['text' => $text]), isOptional: true);
        }
    }
}
