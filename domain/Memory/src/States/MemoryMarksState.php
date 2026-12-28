<?php

declare(strict_types=1);

namespace Domain\Memory\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StartWithHook;
use Domain\Core\Agents\AgentActorType;
use Domain\Memory\Models\Memory;
use Domain\Memory\Support\ContextMarks;
use Generator;

/**
 * Has an agent write down what it must still know and weigh its memories when its context passes a mark, once per mark
 * until the next compaction.
 */
#[State(AgentActorType::class, 'memory.marks', uniqueBy: new Some([]))]
final class MemoryMarksState extends ActorState
{
    /**
     * From this many permanent memories on, the agent goes through them once after each compaction.
     */
    private const int PERMANENT_REVIEW_MINIMUM = 10;

    /**
     * The highest context mark the agent passed since its session began or was compacted, also when it was left out; 0
     * before the first.
     */
    public int $highestPercentPassed = 0;

    /**
     * The last context mark the agent was reminded at since then; 0 before the first.
     */
    public int $lastMarkGiven = 0;

    public function __construct(
        private readonly ContextMarks $marks,
        private readonly StateBuilder $states,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Starts counting the marks again: a new session holds nothing yet, and one after a compaction little. One that is
     * resumed comes in as a hook of its own, and keeps the marks it passed.
     *
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(): array
    {
        $this->highestPercentPassed = 0;
        $this->lastMarkGiven = 0;

        return [];
    }

    /**
     * Reminds the agent when the prompt passes a new mark.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|StartWithHook>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        yield from $this->reminderAtMark($call);
    }

    /**
     * Reminds the agent when the tool passes a new mark.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|StartWithHook>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        yield from $this->reminderAtMark($call);
    }

    // ----------[ Internals ]----------

    /**
     * The request to write down what the agent must still know once the call's context passed a new mark, to weigh its
     * memories when it has some, and to go through its permanent ones at the first mark after a compaction.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|StartWithHook>
     */
    private function reminderAtMark(HookCall $call): Generator
    {
        foreach ($call->contextPercent() as $percent) {
            $mark = $this->marks->chosenAt($percent);

            if ($mark <= $this->highestPercentPassed) {
                return;
            }

            $this->highestPercentPassed = $mark;

            if ($this->marks->isTooSoonAfter($this->lastMarkGiven, $mark, $call->contextWindow())) {
                return;
            }

            $isFirstMark = $this->lastMarkGiven === 0;

            $this->lastMarkGiven = $mark;

            yield new ContextLine(__('memory.prompts.write_at_mark', ['percent' => $percent]));

            if ($this->holdsMemory()) {
                yield new ContextLine(__('memory.prompts.weigh_at_mark'));
                yield new StartWithHook($this->states->build(WeighMemoriesState::class, [], $this->actorId));
            }

            $permanentCount = $this->permanentCount();

            if ($isFirstMark && $permanentCount >= self::PERMANENT_REVIEW_MINIMUM) {
                yield new ContextLine(__('memory.prompts.go_through_permanent', ['count' => $permanentCount]));
            }
        }
    }

    /**
     * Whether the agent holds a memory that can fade, so has one to weigh.
     */
    private function holdsMemory(): bool
    {
        return Memory::query()->forActor($this->actorId)->active()->exists();
    }

    /**
     * How many permanent memories the agent holds, which it goes through after a compaction once there are enough.
     */
    private function permanentCount(): int
    {
        return Memory::query()->forActor($this->actorId)->permanent()->count();
    }
}
