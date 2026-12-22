<?php

declare(strict_types=1);

namespace Domain\Tasks\States;

use App\Engine\Bus\AtomicCommandBatch;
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
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateBuilder;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Events\TaskHandedOut;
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
     * How many edits an agent can still make once it was reminded of a log line.
     */
    private const int EDITS_AFTER_ASKING = 10;

    /**
     * The name of the journal tool a task's log line is written with, as a driver ends the name of its call.
     */
    private const string LOG_TOOL = 'task_logs_create';

    /**
     * The edits the agent made since the last log line or change of a task of its own.
     */
    public int $edits = 0;

    /**
     * The edits each subagent the agent's driver runs made since its last log line, by the driver's id of it.
     *
     * @var array<string, int>
     */
    public array $subagentEdits = [];

    /**
     * Whether the agent finished a task and was not handed its next one yet.
     */
    public bool $needsNextTask = false;

    /**
     * Whether the agent used a tool since this state last refused its stop, so a stop right after that refusal passes
     * and ends the loop.
     */
    public bool $hasWorkedSinceOpenTaskNudge = true;

    /**
     * The tasks this state last refused a stop for, as their ids; empty before its first refusal.
     */
    public string $refusedFor = '';

    /**
     * The status a task of the agent was changed in since its last tool, when so many of them have it that a reminder
     * is due; empty for none.
     */
    public string $changedStatus = '';

    public function __construct(
        private readonly Settings $settings,
        private readonly WorkingProjectReader $projects,
        private readonly AgentsApi $agents,
        private readonly StateBuilder $states,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Holds an edit when the agent was reminded of a log line and went on without writing one.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        foreach ($call->subagentId() as $subagentId) {
            yield from $this->holdSubagentEdit($call, $subagentId);

            return;
        }

        if (
            $call->toolType->isNot(ToolType::Write)
            || $this->edits < $this->editsBeforeLog() + self::EDITS_AFTER_ASKING
        ) {
            return;
        }

        foreach ($this->taskInHand() as $task) {
            yield StateResponse::deny(__('tasks.prompts.log_before_edit', ['task' => $task->nameForAgents()]));

            return;
        }
    }

    /**
     * Counts an edit and reminds the agent of a log line after enough of them or of many tasks left started or in
     * testing, and hands it its next task once it finished one.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|AtomicCommandBatch>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        foreach ($call->subagentId() as $subagentId) {
            yield from $this->countSubagentEdit($call, $subagentId);

            return;
        }

        // A journal command, such as weighing memories or writing a log, is no work that lets the agent stop.
        if ($call->toolType->isNot(ToolType::Journal)) {
            $this->hasWorkedSinceOpenTaskNudge = true;
        }

        if ($call->toolType->is(ToolType::Write)) {
            $this->edits++;

            yield from $this->askForLog();
        }

        yield from $this->nudgeAboutMany();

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
        $started = $this->startedTasks();
        $next = $started === [] ? $this->nextOpenTask() : new None();
        $refused = $started;

        foreach ($next as $task) {
            $refused = [$task];
        }

        $refusedFor = implode(',', array_map(static fn (Task $task): string => $task->id, $refused));

        // Only this state's own refusal for the same tasks lets the next stop pass, unless the agent worked since; a
        // refusal of another state, such as a memory request, does not.
        if (
            Option::fromValue($refusedFor)->isEmpty()
            || (! $this->hasWorkedSinceOpenTaskNudge && $refusedFor === $this->refusedFor)
        ) {
            return;
        }

        $this->hasWorkedSinceOpenTaskNudge = false;
        $this->refusedFor = $refusedFor;

        foreach ($next as $task) {
            yield StateResponse::refuseStop(__('tasks.prompts.next_open', ['named' => $task->nameForAgents()]));

            return;
        }

        yield StateResponse::refuseStop(self::refusalFor($started));
    }

    // ----------[ Events ]----------

    /**
     * Starts the count of edits again once a task of the agent got a log line.
     *
     * @param  TaskLogCreated  $event
     * @return list<never>
     */
    #[ForActor('holderId')]
    public function onTaskLogCreated(TaskLogCreated $event): array
    {
        if ($this->isOwn($event->holderId)) {
            $this->edits = 0;
        }

        return [];
    }

    /**
     * Starts the count of edits again once a task of the agent changed, and remembers in what status it is.
     *
     * @param  TaskUpdated  $event
     * @return list<never>
     */
    #[ForActor('holderId')]
    public function onTaskUpdated(TaskUpdated $event): array
    {
        if ($this->isOwn($event->holderId)) {
            $this->edits = 0;
            $this->changedStatus = $event->status->value;
        }

        return [];
    }

    /**
     * Remembers that a task of the agent became finished or cancelled.
     *
     * @param  TaskEnded  $event
     * @return list<never>
     */
    #[ForActor('holderId')]
    public function onTaskEnded(TaskEnded $event): array
    {
        if ($this->isOwn($event->holderId)) {
            $this->needsNextTask = true;
        }

        return [];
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
     * Holds an edit of the subagent when it was reminded of a log line and went on without writing one.
     *
     * @param  HookCall  $call
     * @param  string  $subagentId
     * @return Generator<mixed, StateResponse>
     */
    private function holdSubagentEdit(HookCall $call, string $subagentId): Generator
    {
        $edits = $this->subagentEdits[$subagentId] ?? 0;

        if ($call->toolType->is(ToolType::Write) && $edits >= $this->editsBeforeLog() + self::EDITS_AFTER_ASKING) {
            yield StateResponse::deny(__('tasks.prompts.subagent_log_before_edit'));
        }
    }

    /**
     * Counts an edit of the subagent and reminds it of a log line after enough of them; its log line starts the count
     * again.
     *
     * @param  HookCall  $call
     * @param  string  $subagentId
     * @return Generator<mixed, ContextLine>
     */
    private function countSubagentEdit(HookCall $call, string $subagentId): Generator
    {
        if (str_ends_with($call->toolName->getOrElse(''), self::LOG_TOOL)) {
            unset($this->subagentEdits[$subagentId]);

            return;
        }

        if ($call->toolType->isNot(ToolType::Write)) {
            return;
        }

        $edits = $this->subagentEdits[$subagentId] = ($this->subagentEdits[$subagentId] ?? 0) + 1;

        if ($edits === $this->editsBeforeLog()) {
            yield new ContextLine(__('tasks.prompts.subagent_log_now', ['count' => $edits]));
        }
    }

    /**
     * Reminds the agent of a log line on the task in hand, once per count.
     *
     * @return Generator<mixed, ContextLine>
     */
    private function askForLog(): Generator
    {
        if ($this->edits !== $this->editsBeforeLog()) {
            return;
        }

        foreach ($this->taskInHand() as $task) {
            $prompt = $task->status->is(TaskStatus::Started) ? 'tasks.prompts.log_now' : 'tasks.prompts.start_and_log';

            yield new ContextLine(__($prompt, [
                'count' => $this->edits,
                'task' => $task->nameForAgents(),
            ]));

            return;
        }

        $this->edits = 0;
    }

    /**
     * Reminds the agent of its tasks when it just put one with many that are started or in testing already; it only says so
     * and holds nothing.
     *
     * @return Generator<int, ContextLine>
     */
    private function nudgeAboutMany(): Generator
    {
        $status = TaskStatus::tryFrom($this->changedStatus);

        $this->changedStatus = '';

        [$setting, $prompt] = match ($status) {
            TaskStatus::Started => [self::MANY_STARTED, 'tasks.prompts.many_started'],
            TaskStatus::Testing => [self::MANY_IN_TESTING, 'tasks.prompts.many_in_testing'],
            default => [null, null],
        };

        if ($status === null || $setting === null) {
            return;
        }

        $count = Task::query()->heldBy($this->actorId)->withStatuses($status)->count();

        if ($count >= $this->settings->numberOf($setting)) {
            yield new ContextLine(__($prompt, ['count' => $count]));
        }
    }

    /**
     * Starts the agent's next open task, and gives back the notice about it, or about where its other tasks are.
     *
     * @return Generator<int, StartNextTaskCommand|TaskHandedOut, Option<TaskResource>, ContextLine|null>
     */
    private function handOutNextTask(): Generator
    {
        $started = yield new StartNextTaskCommand($this->actorId);

        foreach ($started->flatMap(self::taskOf(...)) as $task) {
            yield new TaskHandedOut($task->id, $this->actorId);

            return new ContextLine(__('tasks.prompts.next_task', [
                'task' => $task->nameForAgents(),
                'left' => $this->settings->numberOf(self::TOOL_USES_BEFORE_READING),
            ]));
        }

        return $this->tasksElsewhere();
    }

    /**
     * Shows the agent the open tasks the journal does not start by itself: those of other projects, and those nobody
     * chose the project of; nothing while it works on a task or has none of them.
     */
    private function tasksElsewhere(): ContextLine|null
    {
        if ($this->startedTasks() !== []) {
            return null;
        }

        $open = Task::query()->heldBy($this->actorId)->withStatuses(TaskStatus::Open);

        $counts = [
            'tasks.prompts.other_projects' => $open->clone()
                ->ofOtherProjects($this->projects->projectOf($this->actorId))
                ->count(),
            'tasks.prompts.unknown_project' => $open->ofUnknownProject()->count(),
        ];

        $lines = array_map(trans_choice(...), array_keys(array_filter($counts)), array_filter($counts));

        if ($lines === []) {
            return null;
        }

        return new ContextLine(implode("\n", $lines));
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
     * The task the agent logs on: the one it started, or for a subagent the first it was given that is not
     * of another project.
     *
     * @return Option<Task>
     */
    private function taskInHand(): Option
    {
        $started = Option::fromArraysValue($this->startedTasks(), 0);

        if ($started->isDefined() || $this->agents->findMany(AgentFilters::parentOf($this->actorId))->isEmpty()) {
            return $started;
        }

        return Task::query()
            ->heldBy($this->actorId)
            ->notOfOtherProjects($this->projects->projectOf($this->actorId))
            ->withStatuses(TaskStatus::Open)
            ->nextFirst()
            ->option();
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
     * The open task a main agent should take next instead of stopping; none for a subagent, which stops once it reported.
     *
     * @return Option<Task>
     */
    private function nextOpenTask(): Option
    {
        if ($this->agents->findMany(AgentFilters::parentOf($this->actorId))->isNotEmpty()) {
            return new None();
        }

        return Task::query()->heldBy($this->actorId)->withStatuses(TaskStatus::Open)->nextFirst()->option();
    }

    /**
     * How many edits an agent makes before it is reminded of a log line.
     *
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
        $named = implode(', ', array_map(static fn (Task $task): string => $task->nameForAgents(), $started));

        return __('tasks.prompts.still_started', ['named' => $named]);
    }

    /**
     * The task that was started, as it is now.
     *
     * @param  TaskResource  $started
     * @return Option<Task>
     */
    private static function taskOf(TaskResource $started): Option
    {
        return Task::findById($started->id);
    }
}
