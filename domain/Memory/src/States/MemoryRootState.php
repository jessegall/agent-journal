<?php

declare(strict_types=1);

namespace Domain\Memory\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentActorType;
use Domain\Memory\Commands\FadeMemories\FadeMemoriesCommand;
use Domain\Memory\Models\Memory;
use Generator;
use Override;

/**
 * The state every agent starts with for its memories: it shows them at the start of a session and pushes the states in
 * which the agent keeps and weighs them.
 */
#[State(AgentActorType::class, 'memory.root', isRoot: true)]
final class MemoryRootState extends ActorState
{
    /**
     * The session start memory limit.
     */
    public const string SESSION_START_MEMORY_LIMIT = 'memory.injected_limit';

    /**
     * The tool uses before memory required.
     */
    public const string TOOL_USES_BEFORE_MEMORY_REQUIRED = 'memory.work_before_required';

    /**
     * The weigh at context percents.
     */
    public const string WEIGH_AT_CONTEXT_PERCENTS = 'memory.review_marks';

    public function __construct(
        private readonly Settings $settings,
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
     * Gives the agent its heaviest memories when its session starts; after a compaction it first fades them, and leaves
     * out those that went.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|FadeMemoriesCommand>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        $isAfterCompaction = $call->isAfterCompaction();

        if ($isAfterCompaction) {
            yield new FadeMemoriesCommand($this->actorId);
        }

        $limit = $this->settings->numberOf(self::SESSION_START_MEMORY_LIMIT);

        foreach (Memory::query()->forActor(
            $this->actorId,
        )->active()->heaviestFirst()->limit($limit)->get() as $memory) {
            if ($this->isShown($isAfterCompaction, $memory)) {
                yield new ContextLine($this->lineOf($memory));
            }
        }
    }

    // ----------[ Internals ]----------

    /**
     * The line that shows the memory to the agent.
     */
    private function lineOf(Memory $memory): string
    {
        return __('memory.prompts.memory', [
            'id' => $memory->id,
            'number' => $memory->number,
            'weight' => $memory->weight,
            'memory' => $memory->text,
        ]);
    }

    /**
     * Whether the memory is shown: after a compaction only one that did not fade away.
     */
    private function isShown(bool $isAfterCompaction, Memory $memory): bool
    {
        return ! $isAfterCompaction || $memory->weight > 0;
    }
}
