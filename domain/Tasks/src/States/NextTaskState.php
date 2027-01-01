<?php

declare(strict_types=1);

namespace Domain\Tasks\States;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\WakeLine;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Contracts\AssignmentWait;
use Domain\Core\Agents\Contracts\GoalAssigner;
use Domain\Core\Agents\Contracts\GoalList;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\GoalOffer;
use Domain\Core\Agents\States\GoalState;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Dto\NextTask;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Events\TaskHandedOut;
use Domain\Tasks\Events\TaskNewsReported;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\HeldTaskGoals;
use Domain\Tasks\Support\NextTaskReader;
use Domain\Tasks\Support\TaskFocusReader;
use Domain\Tasks\Support\TaskPriorityReader;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Override;

/**
 * Notifies an agent of its next task and has it go on with its unfinished tasks before it stops.
 */
#[State(AgentActorType::class, 'tasks.next', uniqueBy: new Some([]))]
final class NextTaskState extends GoalState
{
    /**
     * Whether a task of the agent ended and it was not handed its next one yet.
     */
    public bool $needsNextTask = false;

    /**
     * The ids of the tasks a stop was refused for before reminders kept their goals.
     *
     * @var Option<string>
     */
    public Option $refusedFor;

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
        private readonly GoalAssigner $assigner,
        GoalList $goals,
        AssignmentWait $waits,
        RequiredGoals $required,
    ) {
        parent::__construct($goals, $waits, $required);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return parent::isFinished() && $this->refusedFor->isEmpty() && ! $this->needsNextTask && ! $this->isWaiting;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasReminded(GoalItem $goal): bool
    {
        return parent::hasReminded($goal) || $this->wasRefusedFor($goal);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forgetReminders(): void
    {
        parent::forgetReminders();

        $this->refusedFor = new None();
    }

    // ----------[ Hooks ]----------

    /**
     * Hands the agent its next task once one ended, and ends the wait for an agent it started once it worked.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, AtomicCommandBatch>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        if ($call->toolType->isNot(ToolType::Journal)) {
            $this->isWaiting = false;
        }

        $isHandedOut = $this->shouldHandOutTask();

        $this->needsNextTask = false;

        if ($isHandedOut) {
            yield new AtomicCommandBatch($this->handOutNextTask());
        }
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

        $this->forgetGoal(RecordReference::to(Task::class, $event->taskId));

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
     * {@inheritDoc}
     */
    #[Override]
    protected function itemSource(): string
    {
        return HeldTaskGoals::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function suggestion(): Option
    {
        return HeldTaskGoals::suggestionOf($this->actorId, $this->tasks->openTaskOf($this->actorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function passForWorkingChild(): void
    {
        $this->isWaiting = true;
    }

    /**
     * Whether an earlier refusal, kept as a list of task ids, named the goal.
     */
    private function wasRefusedFor(GoalItem $goal): bool
    {
        foreach ($this->refusedFor as $refused) {
            $ids = explode(',', Str::chopStart($refused, 'testing:'));

            return $goal->isInTesting === str_starts_with($refused, 'testing:')
                && $goal->record->isOf(Task::class)
                && in_array($goal->record->id, $ids, true);
        }

        return false;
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
     * Grants the agent its next goal, and gives back the notice about it when it is a task, or about where its other
     * tasks are.
     *
     * @return Generator<int, Command|TaskHandedOut, mixed, ContextLine|null>
     */
    private function handOutNextTask(): Generator
    {
        $granted = yield from $this->assigner->grantInTurn($this->actorId);

        foreach ($granted->flatMap(self::taskOf(...)) as $task) {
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
     * The task the offer named, as it is now; none for a goal of another kind.
     *
     * @param  GoalOffer  $offer
     * @return Option<Task>
     */
    private static function taskOf(GoalOffer $offer): Option
    {
        if (! $offer->record->isOf(Task::class)) {
            return new None();
        }

        return Task::findById($offer->record->id);
    }
}
