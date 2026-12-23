<?php

declare(strict_types=1);

namespace Domain\Memory\States;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentActorType;
use Domain\Memory\Commands\FadeMemories\FadeMemoriesCommand;
use Generator;
use Override;

/**
 * The state every agent starts with for its memories: it fades them after a compaction and pushes the states in which
 * the agent keeps and weighs them.
 */
#[State(AgentActorType::class, 'memory.root', isRoot: true)]
final class MemoryRootState extends ActorState
{
    /**
     * How many memories the overview shows.
     */
    public const string OVERVIEW_MEMORY_LIMIT = 'memory.injected_limit';

    /**
     * The tool uses before memory required.
     */
    public const string TOOL_USES_BEFORE_MEMORY_REQUIRED = 'memory.work_before_required';

    /**
     * The weigh at context percents.
     */
    public const string WEIGH_AT_CONTEXT_PERCENTS = 'memory.review_marks';

    /**
     * The topic of the reminders an agent gets when it wants to stop.
     */
    public const string STOP_TOPIC = 'memory';

    public function __construct(
        private readonly StateBuilder $states,
    ) {}

    // ----------[ Lifecycle ]----------

    /**
     * Pushes the states that watch the agent's work since its last memory and its context marks; the marks come above
     * the work, so a due weighing answers a stop first.
     *
     * @return Generator<mixed, ActorState>
     */
    #[Override]
    public function onEnter(): Generator
    {
        yield $this->states->build(MemoryWorkState::class, [], $this->actorId);
        yield $this->states->build(MemoryMarksState::class, [], $this->actorId);
    }

    // ----------[ Hooks ]----------

    /**
     * Fades the agent's memories after a compaction.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, FadeMemoriesCommand>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        if ($call->isAfterCompaction()) {
            yield new FadeMemoriesCommand($this->actorId);
        }
    }
}
