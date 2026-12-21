<?php

declare(strict_types=1);

namespace Domain\Memory\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StartWithHook;
use Domain\Core\Agents\AgentActorType;
use Domain\Memory\Models\Memory;
use Generator;

/**
 * Has an agent weigh its memories when its context passes a mark, once per mark until the next compaction.
 */
#[State(AgentActorType::class, 'memory.marks', uniqueBy: new Some([]))]
final class MemoryMarksState extends ActorState
{
    /**
     * The highest context mark the agent passed since its last compaction; 0 before the first.
     */
    public int $highestPercentPassed = 0;

    public function __construct(
        private readonly Settings $settings,
        private readonly StateBuilder $states,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Starts counting the marks again after a compaction.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        if ($call->isAfterCompaction()) {
            $this->highestPercentPassed = 0;
        }

        return [];
    }

    /**
     * Requests a weighing when the prompt passes a new mark.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|StartWithHook>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        yield from $this->weighingAtMark($call);
    }

    /**
     * Requests a weighing when the tool passes a new mark.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|StartWithHook>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): Generator
    {
        yield from $this->weighingAtMark($call);
    }

    // ----------[ Internals ]----------

    /**
     * The request to weigh and the weighing state, when the call's context passed a new mark.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|StartWithHook>
     */
    private function weighingAtMark(HookCall $call): Generator
    {
        foreach ($call->contextPercent() as $percent) {
            $mark = $this->markReachedAt($percent);

            if ($this->isNewMark($mark)) {
                $this->highestPercentPassed = $mark;

                $child = $this->states->build(WeighMemoriesState::class, [], $this->actorId);

                yield new ContextLine(__('memory.prompts.weigh_at_mark', ['percent' => $percent]));
                yield new StartWithHook($child);
            }
        }
    }

    /**
     * The highest mark the percent reached; 0 when it reached none.
     */
    private function markReachedAt(int $percent): int
    {
        $marks = $this->settings->listOf(MemoryRootState::WEIGH_AT_CONTEXT_PERCENTS);
        $reached = 0;

        foreach ($marks as $mark) {
            if ($mark > 0 && $mark <= $percent) {
                $reached = max($reached, $mark);
            }
        }

        return $reached;
    }

    /**
     * Whether the mark is higher than the agent passed before, while it holds a memory to weigh.
     */
    private function isNewMark(int $mark): bool
    {
        return $mark > $this->highestPercentPassed && Memory::query()->forActor($this->actorId)->active()->exists();
    }
}
