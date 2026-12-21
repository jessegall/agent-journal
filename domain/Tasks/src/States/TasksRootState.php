<?php

declare(strict_types=1);

namespace Domain\Tasks\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskLogCreated;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Models\Task;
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
     * @return Generator<mixed, ContextLine|UpdateTaskCommand>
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

            yield from $this->handOutNextTask();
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
        if ($event->actorId === $this->actorId) {
            $this->edits = 0;
        }

        return [];
    }

    /**
     * Starts the count of edits again once a task of the agent changed, and remembers that it finished one.
     *
     * @param  TaskUpdated  $event
     * @return list<never>
     */
    public function onTaskUpdated(TaskUpdated $event): array
    {
        if ($event->actorId === $this->actorId) {
            $this->edits = 0;
            $this->needsNextTask = $event->hasEnded;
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
     * Starts the agent's next open task and tells it, unless it has one started or chooses for itself.
     *
     * @return Generator<mixed, ContextLine|UpdateTaskCommand>
     */
    private function handOutNextTask(): Generator
    {
        if ($this->settings->isOn(self::AGENTS_CHOOSE) || $this->startedTasks() !== []) {
            return;
        }

        $next = Task::query()->ownedBy($this->actorId)->withStatuses(TaskStatus::Open)->nextFirst()->option();

        foreach ($next as $task) {
            yield new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started));

            yield new ContextLine(__('tasks.prompts.next_task', [
                'task' => self::nameOf($task),
                'brief' => $task->brief->getOrElse(''),
            ]));
        }
    }

    /**
     * The tasks the agent works on, the lowest number first.
     *
     * @return list<Task>
     */
    private function startedTasks(): array
    {
        return Task::query()->ownedBy($this->actorId)->startedLowestNumberFirst()->get()->values()->all();
    }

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
    private static function nameOf(Task $task): string
    {
        return __('tasks.prompts.task', [
            'id' => $task->id,
            'number' => $task->number,
            'title' => $task->title,
        ]);
    }
}
