<?php

declare(strict_types=1);

namespace Domain\Tasks\States;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use App\Engine\States\WakeLine;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Contracts\AssignmentWait;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Dto\NextTask;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Events\TaskHandedOut;
use Domain\Tasks\Events\TaskNewsReported;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\NextTaskReader;
use Domain\Tasks\Support\TaskFocusReader;
use Domain\Tasks\Support\TaskPriorityReader;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * Notifies an agent of its next task and refuses a stop once for unfinished work it does not wait on.
 */
#[State(AgentActorType::class, 'tasks.next', uniqueBy: new Some([]))]
final class NextTaskState extends ActorState
{
    /**
     * The topic of the reminder an agent gets when it wants to stop.
     */
    private const string STOP_TOPIC = 'task';

    /**
     * Whether a task of the agent ended and it was not handed its next one yet.
     */
    public bool $needsNextTask = false;

    /**
     * The ids of the tasks named in the most recent stop refusal, cleared when the agent works again.
     *
     * @var Option<string>
     */
    public Option $refusedFor;

    /**
     * Whether the agent ever started another agent.
     */
    public bool $startsAgents = false;

    /**
     * Whether the last stop passed for an agent this one started, which keeps the state until the agent works again.
     */
    public bool $isWaiting = false;

    public function __construct(
        private readonly Settings $settings,
        private readonly WorkingProjectReader $projects,
        private readonly ActorNameReader $names,
        private readonly NextTaskReader $tasks,
        private readonly TaskFocusReader $focus,
        private readonly ActorResolver $actors,
        private readonly TaskPriorityReader $priorities,
        private readonly AssignmentWait $waits,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return ! $this->needsNextTask && ! $this->isWaiting && $this->refusedFor->isEmpty();
    }

    // ----------[ Hooks ]----------

    /**
     * Hands the agent its next task once one ended, and lets its next stop be refused again now that it worked.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, AtomicCommandBatch>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        // A journal command, such as weighing memories or writing a log, is no work that lets the agent stop.
        if ($call->toolType->isNot(ToolType::Journal)) {
            $this->refusedFor = new None();
            $this->isWaiting = false;
        }

        $isHandedOut = $this->shouldHandOutTask();

        $this->needsNextTask = false;

        if ($isHandedOut) {
            yield new AtomicCommandBatch($this->handOutNextTask());
        }
    }

    /**
     * Reminds the agent once about testing it can finish, started work, or a task it can take.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        $testing = Task::query()->heldBy($this->actorId)->withStatuses(TaskStatus::Testing)
            ->whereDoesntHave('waits')
            ->nextFirst()
            ->option();

        foreach ($testing as $task) {
            yield from $this->refuseStopOnce('tasks.prompts.still_testing', [self::asNext($task)]);

            return;
        }

        if (! $this->tasks->isTakingNewTasks($this->actorId)) {
            return;
        }

        $started = $this->startedTasks();

        if ($started !== []) {
            yield from $this->refuseStopOnce('tasks.prompts.still_started', array_map(self::asNext(...), $started));

            return;
        }

        $next = $this->tasks->openTaskOf($this->actorId);

        $isFree = $next->filter(
            static fn (NextTask $open): bool => $open->task->holder_actor_id->isEmpty(),
        )->isDefined();

        $prompt = $isFree ? 'tasks.prompts.free_open' : 'tasks.prompts.next_open';

        yield from $this->refuseStopOnce($prompt, [...$next]);
    }

    // ----------[ Events ]----------

    /**
     * Notifies an agent of its next startable task when its current task ends.
     *
     * @param  TaskEnded  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('holderId')]
    public function onTaskEnded(TaskEnded $event): Generator
    {
        if ($event->holderId->select($this->actorId)->isEmpty()) {
            return;
        }

        $this->needsNextTask = true;

        // A task nobody has was given by nobody: the agent takes it at its next tool or stop.
        $own = $this->tasks
            ->startableBy($this->actorId)
            ->filter(static fn (Task $task): bool => $task->holder_actor_id->isDefined());

        foreach ($own as $task) {
            $from = $this->names->nameOf($task->actor_id);
            $line = TaskNews::Given->promptFor($from, $task->projectName(), $task->nameForAgents());

            $writerId = new Some($task->actor_id);

            yield WakeLine::about(RecordReference::to(Task::class, $task->id), $line, $writerId);
        }
    }

    /**
     * Notifies an available agent of the tasks another actor gave, returned or moved for it, with the first to do at the
     * front.
     *
     * @param  TaskNewsReported  $event
     * @return Generator<mixed, WakeLine|TaskHandedOut>
     */
    #[ForActor('holderId')]
    public function onTaskNewsReported(TaskNewsReported $event): Generator
    {
        if (! $this->isNewsForAgent($event)) {
            return;
        }

        if ($event->news->is(TaskNews::Next)) {
            yield new TaskHandedOut($event->taskId, $this->actorId);
        }

        if (! $event->news->isFromJournal() && $this->worksOnAnotherTask($event->taskIds())) {
            return;
        }

        $held = Task::query()->whereKey($event->taskIds())->heldBy($this->actorId)->notEnded()->nextFirst()->inParts();
        $tasks = $this->priorities->mostUrgentFirst(new Collection($held->all()));

        if ($tasks->isEmpty()) {
            return;
        }

        $from = $this->names->nameOf($event->causerId);
        $names = $tasks->map(static fn (Task $named): string => $named->nameForAgents())->values()->all();
        $line = $event->news->promptFor($from, $tasks->firstOrFail()->projectName(), ...$names);

        $first = RecordReference::to(Task::class, $tasks->firstOrFail()->id);

        yield WakeLine::about($first, $line, self::writerOf($event));
    }

    // ----------[ Internals ]----------

    /**
     * Who wrote the news; none for the journal's own.
     *
     * @param  TaskNewsReported  $event
     * @return Option<string>
     */
    private static function writerOf(TaskNewsReported $event): Option
    {
        if ($event->news->isFromJournal()) {
            return new None();
        }

        return new Some($event->causerId);
    }

    /**
     * Whether another actor gave, returned or moved a task for the agent.
     */
    private function isNewsForAgent(TaskNewsReported $event): bool
    {
        return $event->holderId === $this->actorId
            && ($event->causerId !== $this->actorId || $event->news->isFromJournal());
    }

    /**
     * Whether the agent has a started task besides those named in the notice.
     *
     * @param  list<string>  $taskIds
     * @return bool
     */
    private function worksOnAnotherTask(array $taskIds): bool
    {
        return Task::query()
            ->heldBy($this->actorId)
            ->withStatuses(TaskStatus::Started)
            ->whereKeyNot($taskIds)
            ->exists();
    }

    /**
     * Names the tasks blocking the stop if the state has yet to refuse it for those tasks.
     *
     * @param  string  $prompt
     * @param  list<NextTask>  $tasks
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    private function refuseStopOnce(string $prompt, array $tasks): Generator
    {
        if ($tasks === []) {
            return;
        }

        $ids = array_map(static fn (NextTask $next): string => $next->task->id, $tasks);
        $refusedFor = implode(',', $ids);

        if ($prompt === 'tasks.prompts.still_testing') {
            $refusedFor = 'testing:'.$refusedFor;
        }

        // Only this state's own refusal for the same tasks lets the next stop pass; a refusal of another state, such as
        // a memory request, does not.
        if ($this->refusedFor->select($refusedFor)->isDefined()) {
            return;
        }

        $this->isWaiting = $prompt === 'tasks.prompts.still_started' && $this->waitsForStartedAgent();

        if ($this->isWaiting) {
            return;
        }

        $named = implode(', ', array_map(static fn (NextTask $next): string => $next->nameForAgents(), $tasks));
        $text = __($prompt, ['named' => $named]);
        $refusal = StateResponse::refuseStop($text, new Some(self::STOP_TOPIC));

        yield $refusal;
        yield new OnDelivery(fn (): array => $this->noteRefusedFor($refusedFor), new Some($refusal));
    }

    /**
     * Whether an agent this one started is at work, so it may stop with its task started.
     */
    private function waitsForStartedAgent(): bool
    {
        return $this->startsAgents && $this->waits->hasWorkingChild($this->actorId);
    }

    /**
     * The task with no word on where it comes from.
     */
    private static function asNext(Task $task): NextTask
    {
        return new NextTask($task);
    }

    /**
     * Notes the tasks the stop was refused for, so the next stop with the same tasks passes.
     *
     * @param  string  $refusedFor
     * @return list<never>
     */
    private function noteRefusedFor(string $refusedFor): array
    {
        $this->refusedFor = new Some($refusedFor);

        return [];
    }

    /**
     * Whether the journal should start the next task automatically.
     */
    private function shouldHandOutTask(): bool
    {
        return $this->needsNextTask
            && ! $this->settings->isOn(TasksRootState::AGENTS_CHOOSE)
            && $this->tasks->isTakingNewTasks($this->actorId);
    }

    /**
     * Starts the agent's next task, and gives back the notice about it, or about where its other tasks are.
     *
     * @return Generator<int, StartNextTaskCommand|TaskHandedOut, Option<TaskResource>, ContextLine|null>
     */
    private function handOutNextTask(): Generator
    {
        $started = yield new StartNextTaskCommand($this->actorId);

        foreach ($started->flatMap(self::taskOf(...)) as $task) {
            yield new TaskHandedOut($task->id, $this->actorId);

            $source = $this->tasks->sourceOf($this->actorId, $task->id);
            $named = new NextTask($task, $source)->nameForAgents();

            return new ContextLine(__('tasks.prompts.next_task', [
                'task' => $named,
                'left' => $this->settings->numberOf(TasksRootState::TOOL_USES_BEFORE_READING),
            ]));
        }

        foreach ($this->tasksElsewhere() as $line) {
            return $line;
        }

        return null;
    }

    /**
     * Shows the agent the open tasks the journal does not start by itself: those of other projects, those nobody chose
     * the project of, and those left to a choice; nothing while it works on a task or has none of them.
     *
     * @return Option<ContextLine>
     */
    private function tasksElsewhere(): Option
    {
        if ($this->startedTasks() !== []) {
            return new None();
        }

        $open = Task::query()->heldBy($this->actorId)->withStatuses(TaskStatus::Open);

        $counts = [
            'tasks.prompts.other_projects' => $open->clone()
                ->ofOtherProjects($this->projects->projectOf($this->actorId))
                ->count(),
            'tasks.prompts.unknown_project' => $open->clone()->ofUnknownProject()->count(),
            'tasks.prompts.left_to_choice' => $open
                ->workableIn($this->projects->projectOf($this->actorId))
                ->starting(TaskStart::ByChoice)
                ->count(),
        ];

        $lines = array_map(trans_choice(...), array_keys(array_filter($counts)), array_filter($counts));

        if ($lines === []) {
            return new None();
        }

        return new Some(new ContextLine(implode("\n", $lines)));
    }

    /**
     * The tasks the agent works on, the one in focus first.
     *
     * @return list<Task>
     */
    private function startedTasks(): array
    {
        return $this->focus->startedBy($this->actors->actorOf($this->actorId))->values()->all();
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
