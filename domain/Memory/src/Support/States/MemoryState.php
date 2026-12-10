<?php

declare(strict_types=1);

namespace Domain\Memory\Support\States;

use App\Actors\ActorReference;
use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\SessionStarted;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\BaseState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueState;
use App\States\Decisions\ContextLine;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;
use Domain\Memory\Commands\FadeMemories\FadeMemoriesCommand;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resolvers\HeldMemoryResolver;
use Generator;

/**
 * The agent's memories, right above the root of every stack: at the very first session start and after each
 * compaction it notifies them heaviest first, as optional lines the context leaves out when it has no room for them;
 * each compaction first fades every memory by one, once however often it is reported.
 *
 * @deprecated
 */
#[StateType('memory.memories', schemaVersion: 1)]
final class MemoryState extends AgentState implements BaseState, SubjectState, UniqueState
{
    private readonly string $agentId;

    private readonly string $sessionId;

    /**
     * The hook of the last compaction that faded the memories, so a repeated report fades nothing twice.
     */
    private string|null $fadedCompaction = null;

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
     * @return Generator<int, FadeMemoriesCommand|ContextLine>
     */
    public function onContextCompacted(ContextCompacted $input): Generator
    {
        $compaction = $input->identity()->hookId;

        if ($this->needsFadingFor($compaction)) {
            $this->fadedCompaction = $compaction;

            yield new FadeMemoriesCommand();
        }

        foreach ($this->memoryLines() as $line) {
            yield $line;
        }
    }

    // ----------[ Internals ]----------

    /**
     * @return Generator<int, ContextLine>
     */
    private function memoryLines(): Generator
    {
        $agent = ActorReference::forAgent($this->agentId);
        $memories = HeldMemoryResolver::of($agent)->resolve();

        foreach ($memories as $memory) {
            yield new ContextLine(AgentText::of('memory.reminder', ['text' => $memory->text]), isOptional: true);
        }
    }

    private function needsFadingFor(string|null $compaction = null): bool
    {
        return $compaction !== $this->fadedCompaction;
    }
}
