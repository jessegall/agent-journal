<?php

declare(strict_types=1);

namespace Domain\Tasks\States;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StartWithHook;
use App\Engine\States\WakeLine;
use Domain\Core\Agents\AgentActorType;
use Domain\Tasks\Commands\NoteTaskWake\NoteTaskWakeCommand;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskBlockedUnopened;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Events\TaskHandedOut;
use Domain\Tasks\Events\TaskNewsReported;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Models\Task;
use Generator;

/**
 * Keeps which task the agent has in focus, starts its task states and reports many tasks left started or in testing.
 */
#[State(AgentActorType::class, 'tasks.root', isRoot: true)]
final class TasksRootState extends ActorState
{
    /**
     * The setting that holds after how many edits an agent is reminded of a log line.
     */
    public const string EDITS_BEFORE_LOG = 'tasks.edits_before_log';

    /**
     * The setting that leaves the choice of its next task to the agent.
     */
    public const string AGENTS_CHOOSE = 'tasks.agents_choose';

    /**
     * The setting that holds from how many started tasks an agent is reminded to finish some.
     */
    public const string MANY_STARTED = 'tasks.many_started';

    /**
     * The setting that holds from how many tasks in testing an agent is reminded to test some.
     */
    public const string MANY_IN_TESTING = 'tasks.many_in_testing';

    /**
     * The setting that holds how many tools an agent may use before it reads the task the journal gave it.
     */
    public const string TOOL_USES_BEFORE_READING = 'tasks.tool_uses_before_reading';

    /**
     * The tasks the agent started and still works on, the one started last first: that one is in focus.
     *
     * @var list<string>
     */
    public array $startedTaskIds = [];

    /**
     * The status a task of the agent was changed in since its last tool, when so many of them have it that a reminder
     * is due; empty for none.
     *
     * @var Option<string>
     */
    public Option $changedStatus;

    /**
     * How many tasks the last reminder of each status counted, by the status.
     *
     * @var array<string, int>
     */
    public array $remindedCounts = [];

    /**
     * Whether the agent was woken for started tasks and finished no turn since.
     */
    public bool $isWakePending = false;

    /**
     * Whether a turn began since the agent was woken.
     */
    public bool $hasBegunWokenTurn = false;

    public function __construct(
        private readonly Settings $settings,
        private readonly StateBuilder $states,
        private readonly KnownFrameReader $frames,
        private readonly ActorNameReader $names,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Reminds the agent of many tasks left started or in testing, and follows its edits from
     * the first one without a log line.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|StartWithHook>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        yield from $this->reportTaskCount();

        if ($call->toolType->is(ToolType::Write)) {
            yield from $this->startUnlessFollowed(LogReminderState::class);
        }
    }

    /**
     * Notes that a turn began since the agent was woken.
     *
     * @return list<never>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(): array
    {
        $this->hasBegunWokenTurn = $this->isWakePending;

        return [];
    }

    /**
     * Starts the next-task state when the agent stops with work left, and notes that a turn it was woken for ran to its
     * stop.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, NoteTaskWakeCommand|StartWithHook>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if ($this->isWakePending) {
            $this->isWakePending = false;
            $this->hasBegunWokenTurn = false;

            yield new NoteTaskWakeCommand($this->actorId);
        }

        if (! $this->isFollowing(NextTaskState::class) && $this->hasTasksLeft()) {
            yield from $this->startUnlessFollowed(NextTaskState::class);
        }
    }

    // ----------[ Events ]----------

    /**
     * Puts a task the agent just started in focus, takes one it no longer works on out, and remembers in what status a
     * task changed. A change of a task that was started before leaves the focus where it is.
     *
     * @param  TaskUpdated  $event
     * @return list<never>
     */
    #[ForActor('holderId')]
    public function onTaskUpdated(TaskUpdated $event): array
    {
        if ($this->isHolder($event->holderId)) {
            $this->changedStatus = Option::when($event->status->isWorkedOn(), $event->status->value);
            $this->startedTaskIds = $this->startedAfter($event);
        }

        return [];
    }

    /**
     * Starts the next-task state when an agent's task ends.
     *
     * @param  TaskEnded  $event
     * @return Generator<mixed, StartWithHook>
     */
    #[ForActor('holderId')]
    public function onTaskEnded(TaskEnded $event): Generator
    {
        if ($this->isHolder($event->holderId)) {
            yield from $this->startUnlessFollowed(NextTaskState::class);
        }
    }

    /**
     * Starts the notice state for a task assigned, returned or moved for this actor. Being woken again after a turn that
     * broke off without a stop counts as the turn it was woken for.
     *
     * @param  TaskNewsReported  $event
     * @return Generator<mixed, NoteTaskWakeCommand|StartWithHook>
     */
    #[ForActor('holderId')]
    public function onTaskNewsReported(TaskNewsReported $event): Generator
    {
        if ($event->holderId === $this->actorId) {
            $isWoken = $event->news->is(TaskNews::StillStarted);

            if ($isWoken && $this->hasBegunWokenTurn) {
                yield new NoteTaskWakeCommand($this->actorId);
            }

            $this->isWakePending = $this->isWakePending || $isWoken;

            yield from $this->startUnlessFollowed(NextTaskState::class);
        }
    }

    /**
     * Has the agent read the task it was given within a few tool uses, while it still has the task started.
     *
     * @param  TaskHandedOut  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('holderId')]
    public function onTaskHandedOut(TaskHandedOut $event): Generator
    {
        if ($event->holderId === $this->actorId && $this->hasStarted($event->taskId)) {
            yield $this->states->build(ReadTaskState::class, ['taskId' => $event->taskId], $this->actorId);
        }
    }

    /**
     * Tells the agent that an agent it started left a task blocked with nothing to open it.
     *
     * @param  TaskBlockedUnopened  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('parentActorId')]
    public function onTaskBlockedUnopened(TaskBlockedUnopened $event): Generator
    {
        if ($event->parentActorId === $this->actorId) {
            yield WakeLine::about(RecordReference::to(Task::class, $event->taskId), __('tasks.prompts.blocked_unopened', [
                'name' => $this->names->nameOf($event->blockerActorId),
                'number' => $event->number,
            ]));
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the agent has the task and it is started.
     */
    private function hasStarted(string $taskId): bool
    {
        return Task::query()->heldBy($this->actorId)->withStatuses(TaskStatus::Started)->whereKey($taskId)->exists();
    }

    /**
     * The tasks the agent works on after the change, the one started last first.
     *
     * @param  TaskUpdated  $event
     * @return list<string>
     */
    private function startedAfter(TaskUpdated $event): array
    {
        $known = $this->startedTaskIds === [] ? $this->startedIdsByTime() : $this->startedTaskIds;
        $isStarted = $event->status->is(TaskStatus::Started);

        if ($isStarted && in_array($event->taskId, $known, true)) {
            return $known;
        }

        $others = array_values(array_diff($known, [$event->taskId]));

        if ($isStarted) {
            return [$event->taskId, ...$others];
        }

        return $others;
    }

    /**
     * The tasks the agent works on by the time they were started, for one whose state keeps none yet.
     *
     * @return list<string>
     */
    private function startedIdsByTime(): array
    {
        return Task::query()->heldBy($this->actorId)->startedLastFirst()->pluck('id')->values()->all();
    }

    /**
     * Whether the child state is on the agent's stack.
     *
     * @param  class-string<ActorState>  $child
     * @return bool
     */
    private function isFollowing(string $child): bool
    {
        return $this->frames->holdersOf($child, [$this->actorId]) !== [];
    }

    /**
     * Whether the agent holds a task that is started, open or in testing; a started one it keeps needs no query.
     */
    private function hasTasksLeft(): bool
    {
        return $this->startedTaskIds !== [] || Task::query()->heldBy($this->actorId)
            ->withStatuses(TaskStatus::Started, TaskStatus::Open, TaskStatus::Testing)
            ->exists();
    }

    /**
     * Starts the child with the same hook call or event, unless it is on the agent's stack and answered already.
     *
     * @param  class-string<ActorState>  $child
     * @return Generator<mixed, StartWithHook>
     */
    private function startUnlessFollowed(string $child): Generator
    {
        if (! $this->isFollowing($child)) {
            yield new StartWithHook($this->states->build($child, [], $this->actorId));
        }
    }

    /**
     * Reminds the agent of its tasks when it just put one with many that are started or in testing already; it only says so
     * and holds nothing.
     *
     * @return Generator<int, ContextLine>
     */
    private function reportTaskCount(): Generator
    {
        $changed = $this->changedStatus;

        $this->changedStatus = new None();

        foreach ($changed as $value) {
            $status = TaskStatus::from($value);

            $threshold = match ($status) {
                TaskStatus::Started => [self::MANY_STARTED, 'tasks.prompts.many_started'],
                TaskStatus::Testing => [self::MANY_IN_TESTING, 'tasks.prompts.many_in_testing'],
                default => [],
            };

            if ($threshold === []) {
                return;
            }

            [$setting, $prompt] = $threshold;
            $count = Task::query()->heldBy($this->actorId)->withStatuses($status)->count();

            if ($this->isWorthReminding($status, $count, $this->settings->numberOf($setting))) {
                yield new ContextLine(__($prompt, ['count' => $count]));
            }
        }
    }

    /**
     * Whether so many tasks in the status are worth a line: from the threshold on, and then only once as many were added
     * again.
     */
    private function isWorthReminding(TaskStatus $status, int $count, int $threshold): bool
    {
        $counted = Option::fromArraysValue($this->remindedCounts, $status->value)->getOrElse(0);

        if ($count < $threshold) {
            unset($this->remindedCounts[$status->value]);

            return false;
        }

        if ($count < $counted + $threshold) {
            return false;
        }

        $this->remindedCounts[$status->value] = $count;

        return true;
    }

    /**
     * Whether the holder a task has is this agent.
     *
     * @param  Option<string>  $holderId
     * @return bool
     */
    private function isHolder(Option $holderId = new None()): bool
    {
        return $holderId->select($this->actorId)->isDefined();
    }
}
