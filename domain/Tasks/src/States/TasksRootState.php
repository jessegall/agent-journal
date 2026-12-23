<?php

declare(strict_types=1);

namespace Domain\Tasks\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
use Domain\Core\Agents\AgentActorType;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Events\TaskHandedOut;
use Domain\Tasks\Events\TaskNewsReported;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Models\Task;
use Generator;

/**
 * Starts the agent's task states and reports when many tasks are started or in testing.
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
     * The status a task of the agent was changed in since its last tool, when so many of them have it that a reminder
     * is due; empty for none.
     *
     * @var Option<string>
     */
    public Option $changedStatus;

    public function __construct(
        private readonly Settings $settings,
        private readonly StateBuilder $states,
        private readonly KnownFrameReader $frames,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Reminds the agent of many tasks left started or in testing, and follows its edits and those of its subagents from
     * the first one without a log line.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|StartWithHook>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        if (! $call->isSubagentTool()) {
            yield from $this->reportTaskCount();
        }

        if ($call->toolType->is(ToolType::Write)) {
            yield from $this->startUnlessFollowed(LogReminderState::class);
        }
    }

    /**
     * Starts the next-task state when the agent stops with work left.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StartWithHook>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        $left = Task::query()->heldBy($this->actorId)->withStatuses(TaskStatus::Started, TaskStatus::Open);

        if ($left->exists()) {
            yield from $this->startUnlessFollowed(NextTaskState::class);
        }
    }

    // ----------[ Events ]----------

    /**
     * Remembers in what status a task of the agent changed.
     *
     * @param  TaskUpdated  $event
     * @return list<never>
     */
    #[ForActor('holderId')]
    public function onTaskUpdated(TaskUpdated $event): array
    {
        if ($this->isHolder($event->holderId)) {
            $this->changedStatus = Option::when($event->status->isWorkedOn(), $event->status->value);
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
     * Starts the notice state for a task assigned, returned or moved for this actor.
     *
     * @param  TaskNewsReported  $event
     * @return Generator<mixed, StartWithHook>
     */
    #[ForActor('holderId')]
    public function onTaskNewsReported(TaskNewsReported $event): Generator
    {
        if ($event->holderId === $this->actorId) {
            yield from $this->startUnlessFollowed(NextTaskState::class);
        }
    }

    /**
     * Has the agent read the task it was given within a few tool uses.
     *
     * @param  TaskHandedOut  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('holderId')]
    public function onTaskHandedOut(TaskHandedOut $event): Generator
    {
        if ($event->holderId === $this->actorId) {
            yield $this->states->build(ReadTaskState::class, ['taskId' => $event->taskId], $this->actorId);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Starts the child with the same hook call or event, unless it is on the agent's stack and answered already.
     *
     * @param  class-string<ActorState>  $child
     * @return Generator<mixed, StartWithHook>
     */
    private function startUnlessFollowed(string $child): Generator
    {
        if ($this->frames->holdersOf($child, [$this->actorId]) === []) {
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

            if ($count >= $this->settings->numberOf($setting)) {
                yield new ContextLine(__($prompt, ['count' => $count]));
            }
        }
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
