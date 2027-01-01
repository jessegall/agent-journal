<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\PositionedGoalSource;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Support\ItemStandings;
use Domain\Tasks\Dto\NextTask;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Mcp\Tools\IndexTasksTool;
use Domain\Tasks\Mcp\Tools\TaskOverviewTool;
use Domain\Tasks\Models\Task;
use Illuminate\Database\Eloquent;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;

/**
 * The tasks agents have as goals: testing that waits for nothing first, then the started ones in focus order, then the
 * rest.
 */
final readonly class HeldTaskGoals implements PositionedGoalSource
{
    public function __construct(
        private TaskFocusReader $focus,
        private TaskPriorityReader $priorities,
        private AgentsApi $agents,
        private ActorResolver $actors,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(array $actorIds): array
    {
        $held = $this->heldBy($actorIds);

        if ($held->isEmpty()) {
            return [];
        }

        $this->priorities->load(new Eloquent\Collection($held->all()));

        $paused = $this->takingNoNewTasks($held);
        $items = [];

        foreach ($held->groupBy(static fn (Task $task): string => $task->holder_actor_id->get()) as $actorId => $tasks) {
            $isPaused = in_array((string) $actorId, $paused, true);

            $ordered = $this->inOrder((string) $actorId, $tasks);
            $focus = array_find($ordered, static fn (Task $task): bool => $task->status->is(TaskStatus::Started));

            foreach ($ordered as $task) {
                $items[] = self::itemOf($task, $isPaused, $task === $focus);
            }
        }

        return $items;
    }

    /**
     * {@inheritDoc}
     *
     * Every actor reads every task.
     */
    #[Override]
    public function standingsOf(Actor $viewer, array $targets, array $covered): array
    {
        $holderIds = array_map(static fn (GoalItem $target): string => $target->actorId, $targets);

        return ItemStandings::of($this->items(array_values(array_unique($holderIds))), $targets, $covered);
    }

    /**
     * The task the agent may take next, as the goal it is suggested to take; none when there is none for it.
     *
     * @param  string  $actorId
     * @param  Option<NextTask>  $next
     * @return Option<GoalItem>
     */
    public static function suggestionOf(string $actorId, Option $next = new None()): Option
    {
        return $next->map(static fn (NextTask $open): GoalItem => self::goalOf(
            $open->task,
            $actorId,
            __(self::openPromptOf($open->task), ['named' => $open->sourcedPrompt(self::taskPrompt($open->task))]),
            false,
        ));
    }

    /**
     * The unfinished tasks the actors have.
     *
     * @param  list<string>  $actorIds
     * @return Collection<int, Task>
     */
    private function heldBy(array $actorIds): Collection
    {
        $held = new Collection();

        foreach (array_chunk($actorIds, QueryLimit::RECORD_LIMIT) as $part) {
            $found = Task::query()->heldByAnyOf($part)->notEnded()->with('waits')->nextFirst()
                ->limit(QueryLimit::RECORD_LIMIT)
                ->get();

            $held->push(...$found->all());
        }

        return $held;
    }

    /**
     * Those of the holders of started tasks that take no new tasks.
     *
     * @param  Collection<int, Task>  $held
     * @return list<string>
     */
    private function takingNoNewTasks(Collection $held): array
    {
        $holderIds = $held->filter(static fn (Task $task): bool => $task->status->is(TaskStatus::Started))
            ->map(static fn (Task $task): string => $task->holder_actor_id->get())
            ->unique()
            ->values()
            ->all();

        if ($holderIds === []) {
            return [];
        }

        return $this->agents->findMany(AgentFilters::forActors($holderIds)->takingNoNewTasks()->limit(count($holderIds)))
            ->map(static fn (AgentContract $agent): string => $agent->actorId)
            ->values()
            ->all();
    }

    /**
     * The tasks of one agent in the order it goes on with them.
     *
     * @param  string  $actorId
     * @param  Collection<int, Task>  $tasks
     * @return list<Task>
     */
    private function inOrder(string $actorId, Collection $tasks): array
    {
        $started = $tasks->filter(static fn (Task $task): bool => $task->status->is(TaskStatus::Started))
            ->sortByDesc(static fn (Task $task): string => $task->started_at->getOrElse('0'));

        $testing = $tasks->filter(self::isReadyToTest(...));

        $rest = $tasks->reject(static fn (Task $task): bool => $task->status->is(TaskStatus::Started)
            || self::isReadyToTest($task));

        return [...$testing, ...$this->focus->inFocusOrder($this->actors->actorOf($actorId), $started), ...$rest];
    }

    /**
     * Whether the task is in testing and waits for nothing.
     */
    private static function isReadyToTest(Task $task): bool
    {
        return $task->status->is(TaskStatus::Testing) && $task->waits->isEmpty();
    }

    /**
     * The held task as a goal, active while the agent can go on with it now.
     */
    private static function itemOf(Task $task, bool $isPaused, bool $isInOverview): GoalItem
    {
        $isStarted = $task->status->is(TaskStatus::Started);
        $isReadyToTest = self::isReadyToTest($task);

        $prompt = match (true) {
            $isReadyToTest => 'tasks.prompts.still_testing',
            $isStarted => 'tasks.prompts.still_started',
            default => self::openPromptOf($task),
        };

        return self::goalOf(
            $task,
            $task->holder_actor_id->get(),
            __($prompt, ['named' => self::taskPrompt($task)]),
            $isReadyToTest || ($isStarted && ! $isPaused),
            $isInOverview,
        );
    }

    /**
     * What an agent is told of an open task, by whether somebody has it.
     */
    private static function openPromptOf(Task $task): string
    {
        if ($task->holder_actor_id->isDefined()) {
            return 'tasks.prompts.next_open';
        }

        return 'tasks.prompts.free_open';
    }

    /**
     * How a sentence names the task, with a place for its title.
     */
    private static function taskPrompt(Task $task): string
    {
        return __('tasks.prompts.goal_task', [
            'id' => $task->id,
            'number' => $task->number,
            'title' => GoalItem::NAME_PLACE,
        ]);
    }

    /**
     * What has the agent go on with the task.
     */
    private static function promptFor(RecordReference $record): string
    {
        return __('tasks.prompts.go_on_with', ['task' => $record->toText()]);
    }

    /**
     * The task as a goal of the agent.
     */
    private static function goalOf(
        Task $task,
        string $actorId,
        string $sentence,
        bool $isActive,
        bool $isInOverview = false,
    ): GoalItem {
        $title = Str::squish($task->title);

        $values = [
            'number' => $task->number,
            'title' => $title,
        ];

        $unquoted = Str::remove(['"', '“', '”', '„', '«', '»'], $title);

        $label = __('tasks.goal.label', [
            ...$values,
            'title' => $unquoted,
        ]);

        return new GoalItem(
            actorId: $actorId,
            record: RecordReference::to(Task::class, $task->id),
            goal: $task,
            holderRevision: $task->holder_revision,
            sentence: $sentence,
            name: $task->title,
            priority: $task->priority(),
            isActive: $isActive,
            isInTesting: $task->status->is(TaskStatus::Testing),
            label: new Some($label),
            brief: $task->brief->map(strval(...)),
            isInOverview: $isInOverview,
            readBrief: new Some(__('tasks.goal.read_brief')),
            readingTool: new Some(TaskOverviewTool::NAME),
            restartWords: Option::when($task->status->is(TaskStatus::Started), static fn (): string => self::promptFor(
                RecordReference::to(Task::class, $task->id),
            )),
            ownerActorId: new Some($task->actor_id),
            status: new Some($task->status->label()),
            listingTool: new Some(IndexTasksTool::NAME),
        );
    }
}
