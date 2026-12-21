<?php

declare(strict_types=1);

namespace Domain\Tasks\States;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Events\TaskLogCreated;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Generator;

/**
 * Holds an agent's stop once while it has a task started, asking it to log, close or block the task first; the stop
 * right after passes, so an agent is never stuck.
 */
#[State(AgentActorType::class, 'tasks.root', isRoot: true)]
final class TasksRootState extends ActorState
{
    /**
     * The setting that holds after how many edits an agent is asked for a log line.
     */
    public const string EDITS_BEFORE_LOG = 'tasks.edits_before_log';

    /**
     * The setting that leaves the choice of its next task to the agent.
     */
    public const string AGENTS_CHOOSE = 'tasks.agents_choose';

    /**
     * How many edits an agent can still make once it was asked for a log line.
     */
    private const int EDITS_AFTER_ASKING = 10;

    /**
     * The edits the agent made since the last log line or change of a task of its own.
     */
    public int $edits = 0;

    /**
     * Whether the agent finished a task and was not handed its next one yet.
     */
    public bool $needsNextTask = false;

    public function __construct(private readonly Settings $settings) {}

    // ----------[ Hooks ]----------

    /**
     * Holds an edit when the agent was asked for a log line and went on without writing one.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::ToolRequested, includesSubagents: false)]
    public function onToolRequested(HookCall $call): Generator
    {
        if ($call->toolType->isNot(ToolType::Write) || $this->edits < $this->editsBeforeLog() + self::EDITS_AFTER_ASKING) {
            return;
        }

        foreach ($this->startedTasks() as $task) {
            yield StateResponse::deny(__('tasks.prompts.log_before_edit', ['task' => self::nameOf($task)]));

            return;
        }
    }

    /**
     * Counts an edit and asks for a log line after enough of them, and hands the agent its next task once it finished
     * one.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|AtomicCommandBatch>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): Generator
    {
        if ($call->toolType->is(ToolType::Write)) {
            $this->edits++;

            yield from $this->askForLog();
        }

        if ($this->needsNextTask) {
            $this->needsNextTask = false;

            if (! $this->settings->isOn(self::AGENTS_CHOOSE)) {
                yield new AtomicCommandBatch($this->handOutNextTask());
            }
        }
    }

    /**
     * Refuses the stop while the agent has a task started, unless it was refused just before.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if ($call->isAfterRefusedStop()) {
            return;
        }

        $started = $this->startedTasks();

        if ($started !== []) {
            yield StateResponse::refuseStop(self::refusalFor($started));
        }
    }

    // ----------[ Events ]----------

    /**
     * Starts the count of edits again once a task of the agent got a log line.
     *
     * @param  TaskLogCreated  $event
     * @return list<never>
     */
    public function onTaskLogCreated(TaskLogCreated $event): array
    {
        if ($this->isOwn($event->holderId)) {
            $this->edits = 0;
        }

        return [];
    }

    /**
     * Starts the count of edits again once a task of the agent changed.
     *
     * @param  TaskUpdated  $event
     * @return list<never>
     */
    public function onTaskUpdated(TaskUpdated $event): array
    {
        if ($this->isOwn($event->holderId)) {
            $this->edits = 0;
        }

        return [];
    }

    /**
     * Remembers that a task of the agent became finished or cancelled.
     *
     * @param  TaskEnded  $event
     * @return list<never>
     */
    public function onTaskEnded(TaskEnded $event): array
    {
        if ($this->isOwn($event->holderId)) {
            $this->needsNextTask = true;
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Asks for a log line on the task in hand, once per count.
     *
     * @return Generator<mixed, ContextLine>
     */
    private function askForLog(): Generator
    {
        if ($this->edits !== $this->editsBeforeLog()) {
            return;
        }

        foreach ($this->startedTasks() as $task) {
            yield new ContextLine(__('tasks.prompts.log_now', [
                'count' => $this->edits,
                'task' => self::nameOf($task),
            ]));

            return;
        }

        $this->edits = 0;
    }

    /**
     * Starts the agent's next open task, and gives back what tells the agent so; nothing when none was started.
     *
     * @return Generator<int, StartNextTaskCommand, Option<TaskResource>, ContextLine|null>
     */
    private function handOutNextTask(): Generator
    {
        $started = yield new StartNextTaskCommand($this->actorId);

        return $started->map(static fn (TaskResource $task): ContextLine => new ContextLine(__('tasks.prompts.next_task', [
            'task' => self::nameOf($task),
            'brief' => $task->brief->getOrElse(''),
        ])))->getOrElse(null);
    }

    /**
     * Whether the holder a task has is this agent.
     *
     * @param  Option<string>  $holderId
     * @return bool
     */
    private function isOwn(Option $holderId): bool
    {
        return $holderId->select($this->actorId)->isDefined();
    }

    /**
     * The tasks the agent works on, the lowest number first.
     *
     * @return list<Task>
     */
    private function startedTasks(): array
    {
        return Task::query()->heldBy($this->actorId)->startedLowestNumberFirst()->get()->values()->all();
    }

    /**
     * @return int
     */
    private function editsBeforeLog(): int
    {
        return $this->settings->numberOf(self::EDITS_BEFORE_LOG);
    }

    /**
     * What the agent reads when its stop is refused: the tasks still started, and what to do with each.
     *
     * @param  non-empty-list<Task>  $started
     * @return string
     */
    private static function refusalFor(array $started): string
    {
        $named = implode(', ', array_map(self::nameOf(...), $started));

        return __('tasks.prompts.still_started', ['named' => $named]);
    }

    /**
     * The task as the agent reads it: its id, its number and its title.
     */
    private static function nameOf(Task|TaskResource $task): string
    {
        return __('tasks.prompts.task', [
            'id' => $task->id,
            'number' => $task->number,
            'title' => $task->title,
        ]);
    }
}
