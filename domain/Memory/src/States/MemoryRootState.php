<?php

declare(strict_types=1);

namespace Domain\Memory\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Settings\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextAccess;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ContextSource;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Scripting\AgentRecipient;
use Domain\Memory\Commands\FadeMemories\FadeMemoriesCommand;
use Domain\Memory\Events\MemoriesWeighed;
use Domain\Memory\Events\MemoryCreated;
use Domain\Memory\Models\Memory;
use Generator;
use Override;

/**
 * The root state of every agent: it shows the agent its heaviest memories when a session starts, and holds the agent
 * once at a stop when it worked a long time without making or weighing a memory.
 */
#[State(AgentRecipient::class, 'memory.root', isRoot: true)]
final class MemoryRootState extends ActorState implements ContextSource
{
    public const string SESSION_START_MEMORY_LIMIT = 'memory.injected_limit';

    public const string TOOL_USES_BEFORE_MEMORY_REQUIRED = 'memory.work_before_required';

    public const string WEIGH_AT_CONTEXT_PERCENTS = 'memory.review_marks';

    /**
     * The tool uses since the agent last made or weighed a memory.
     */
    public int $toolUses = 0;

    /**
     * Whether the agent was held at a stop since it last made or weighed a memory.
     */
    public bool $wasStopRefused = false;

    /**
     * The highest context mark the agent passed since its context was last compacted.
     */
    public int $highestPercentPassed = 0;

    /**
     * Whether the agent must weigh every memory it holds, since it passed a context mark.
     */
    public bool $isWeighingDue = false;

    /**
     * The memories the agent weighed since the weighing became due.
     *
     * @var list<string>
     */
    public array $weighedIds = [];

    public function __construct(private readonly Settings $settings) {}

    /**
     * Who may read the memory lines the state gives: the agent alone.
     */
    #[Override]
    public function contextAccess(): ContextAccess
    {
        return new ContextAccess(isActorOnly: true);
    }

    // ----------[ Hooks ]----------

    /**
     * Shows the agent its heaviest active memories, at most the injected limit.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|FadeMemoriesCommand>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        $isAfterCompaction = $call->isAfterCompaction();

        if ($isAfterCompaction) {
            $this->highestPercentPassed = 0;
            $this->isWeighingDue = false;

            yield new FadeMemoriesCommand($this->actorId);
        }

        $limit = $this->settings->numberOf(self::SESSION_START_MEMORY_LIMIT);

        foreach (Memory::query()->ofActor($this->actorId)->active()->heaviestFirst()->limit($limit)->get() as $memory) {
            if ($this->isShown($isAfterCompaction, $memory)) {
                yield new ContextLine($this->lineOf($memory));
            }
        }
    }

    /**
     * Has the agent weigh its memories when its context passed a mark.
     *
     * @param  HookCall  $call
     * @return iterable<ContextLine>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): iterable
    {
        return $this->reviewAtMark($call);
    }

    /**
     * Counts the tool use and has the agent weigh its memories when its context passed a mark.
     *
     * @param  HookCall  $call
     * @return iterable<ContextLine>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): iterable
    {
        $this->toolUses++;

        return $this->reviewAtMark($call);
    }

    /**
     * Holds the agent once when it worked long without making or weighing a memory.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if ($this->mustDemandWeighing($call)) {
            yield StateResponse::refuseStop(__('memory.states.root.hold_until_weighed'));

            return;
        }

        if ($this->mustRefuseStop()) {
            $this->wasStopRefused = true;

            yield StateResponse::refuseStop(__('memory.states.root.hold_until_kept'));
        }
    }

    // ----------[ Events ]----------

    /**
     * Starts the count again when the agent made a memory.
     *
     * @param  MemoryCreated  $event
     * @return iterable<never>
     */
    public function onMemoryCreated(MemoryCreated $event): iterable
    {
        return $this->startCountAgainFor($event->actorId);
    }

    /**
     * Starts the count again when the agent weighed memories.
     *
     * @param  MemoriesWeighed  $event
     * @return iterable<never>
     */
    public function onMemoriesWeighed(MemoriesWeighed $event): iterable
    {
        if ($this->isActingActor($event->actorId)) {
            $weighed = array_unique([...$this->weighedIds, ...$event->memoryIds]);

            $this->weighedIds = array_values($weighed);
        }

        if ($this->isFullWeighing($event)) {
            $this->isWeighingDue = false;
            $this->weighedIds = [];
        }

        return $this->startCountAgainFor($event->actorId);
    }

    // ----------[ Internals ]----------

    /**
     * Whether the stop is the first one after enough work with no memory made or weighed.
     */
    private function mustRefuseStop(): bool
    {
        $required = $this->settings->numberOf(self::TOOL_USES_BEFORE_MEMORY_REQUIRED);

        return ! $this->wasStopRefused && $this->toolUses >= $required;
    }

    /**
     * Forgets the tool uses and the hold when the event is about this state's agent.
     *
     * @param  string  $actorId
     * @return iterable<never>
     */
    private function startCountAgainFor(string $actorId): iterable
    {
        if ($this->isActingActor($actorId)) {
            $this->toolUses = 0;
            $this->wasStopRefused = false;
        }

        return [];
    }

    /**
     * A line asking the agent to weigh its memories, the first time its context passes a mark it had not passed yet.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    private function reviewAtMark(HookCall $call): Generator
    {
        foreach ($call->contextPercent() as $percent) {
            $mark = $this->markReachedAt($percent);

            if ($this->isNewMark($mark)) {
                $this->highestPercentPassed = $mark;
                $this->isWeighingDue = true;
                $this->weighedIds = [];

                yield new ContextLine(__('memory.states.root.review_at_mark.text', ['percent' => $percent]));
            }
        }
    }

    /**
     * The highest review mark at or below the percent; 0 when the percent is below every mark.
     */
    private function markReachedAt(int $percent): int
    {
        $marks = $this->settings->listOf(self::WEIGH_AT_CONTEXT_PERCENTS);
        $reached = 0;

        foreach ($marks as $mark) {
            if ($this->isReachedMark($mark, $percent)) {
                $reached = max($reached, $mark);
            }
        }

        return $reached;
    }

    /**
     * The context line that shows a memory by its number and weight.
     */
    private function lineOf(Memory $memory): string
    {
        return __('memory.states.root.line_of', [
            'number' => $memory->number,
            'weight' => $memory->weight,
            'memory' => $memory->text,
        ]);
    }

    /**
     * Whether the memory is read after a compaction or has a weight above zero.
     */
    private function isShown(bool $isAfterCompaction, Memory $memory): bool
    {
        return ! $isAfterCompaction || $memory->weight > 0;
    }

    /**
     * Whether a review is due and the stop was not refused already.
     */
    private function mustDemandWeighing(HookCall $call): bool
    {
        return $this->isWeighingDue && ! $call->isAfterRefusedStop();
    }

    /**
     * Whether the event is the actor's and, with what it weighed before since the weighing became due, covers every
     * memory.
     */
    private function isFullWeighing(MemoriesWeighed $event): bool
    {
        return $this->isActingActor($event->actorId) && ! $this->hasActiveMemoryOutside($this->weighedIds);
    }

    /**
     * Whether the actor has an active memory that is not among the ids.
     *
     * @param  list<string>  $memoryIds
     * @return bool
     */
    private function hasActiveMemoryOutside(array $memoryIds): bool
    {
        return Memory::query()->ofActor($this->actorId)->active()->outsideIds($memoryIds)->exists();
    }

    /**
     * Whether the actor is the one of this state.
     */
    private function isActingActor(string $actorId): bool
    {
        return $actorId === $this->actorId;
    }

    /**
     * Whether the mark is past the one passed and the actor has active memories.
     */
    private function isNewMark(int $mark): bool
    {
        return $mark > $this->highestPercentPassed && Memory::query()->ofActor($this->actorId)->active()->exists();
    }

    /**
     * Whether the value is above zero and not above the percent.
     */
    private function isReachedMark(int $value, int $percent): bool
    {
        return $value > 0 && $value <= $percent;
    }
}
