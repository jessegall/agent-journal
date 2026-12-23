<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Resolvers;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Data\CurrentTaskData;
use Domain\Tasks\Data\CurrentTaskLineData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads which task the agent of the chat works on now: the started one it last started or wrote on. What its subagents
 * and the other agents of the chat work on stands with it.
 *
 * @implements PageResolver<Option<CurrentTaskData>>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class CurrentTaskResolver implements PageResolver
{
    /**
     * The most started tasks looked at.
     */
    private const int TASKS_READ = 100;

    /**
     * The most tasks of other agents shown.
     */
    private const int OTHERS_SHOWN = 3;

    public function __construct(private ChatRequest $request, private AgentsApi $agents) {}

    /**
     * The task and those of the others; none while the agent of the chat has no started task.
     *
     * @return Option<CurrentTaskData>
     */
    #[Override]
    public function resolve(): Option
    {
        $members = $this->agents->findMany(AgentFilters::forActors($this->request->record()->memberActorIds()));
        $subagents = $this->agents->findMany(AgentFilters::startedIn($this->request->runSubject()));
        $memberNames = $members->pluck('name', 'actorId');
        $names = $subagents->pluck('name', 'actorId')->merge($memberNames);
        $tasks = self::currentTasksOf(array_map(strval(...), $names->keys()->all()));

        // While only subagents work, the newest of their tasks leads the card, so their work always shows.
        $current = $tasks->first(static fn (Task $task): bool => $memberNames->has(self::holderIdOf($task)))
            ?? $tasks->first();

        return Option::fromValue($current)->map(
            fn (Task $task): CurrentTaskData => $this->dataOf($task, $tasks->reject($task->is(...)), $names),
        );
    }

    /**
     * The task each of the actors works on now, the one worked on last first.
     *
     * @param  list<string>  $actorIds
     * @return Collection<int, Task>
     */
    private static function currentTasksOf(array $actorIds): Collection
    {
        return Task::query()
            ->heldBy(...$actorIds)
            ->withStatuses(TaskStatus::Started)
            ->lastChangedFirst(self::TASKS_READ)
            ->get()
            ->load('logs')
            ->sortByDesc(static fn (Task $task): int => self::workedOnAt($task)->getTimestamp())
            ->unique(self::holderIdOf(...))
            ->values()
            ->toBase();
    }

    /**
     * The actor that has the task.
     */
    private static function holderIdOf(Task $task): string
    {
        return $task->holder_actor_id->getOrElse('');
    }

    /**
     * When its holder last started the task or wrote on it.
     */
    private static function workedOnAt(Task $task): Carbon
    {
        $startedAt = $task->started_at->map(Carbon::parse(...))->getOrElse($task->created_at);

        return self::lastLogOf($task)
            ->map(static fn (TaskLog $log): Carbon => $log->created_at->max($startedAt))
            ->getOrElse($startedAt);
    }

    /**
     * The last line the holder of the task wrote on it.
     *
     * @param  Task  $task
     * @return Option<TaskLog>
     */
    private static function lastLogOf(Task $task): Option
    {
        return Option::fromValue(
            $task->logs->where('actor_id', self::holderIdOf($task))->sortByDesc('number')->first(),
        );
    }

    /**
     * The task as it shows, with those of the others below it.
     *
     * @param  Task  $task
     * @param  Collection<int, Task>  $others
     * @param  Collection<string, string>  $names
     * @return CurrentTaskData
     */
    private function dataOf(Task $task, Collection $others, Collection $names): CurrentTaskData
    {
        return new CurrentTaskData(
            key: $task->id,
            agentName: $names->get(self::holderIdOf($task), ''),
            number: $task->number,
            title: $task->title,
            href: $this->addressOf($task),
            startedAt: self::startedAtOf($task),
            others: $others
                ->take(self::OTHERS_SHOWN)
                ->map(fn (Task $other): CurrentTaskLineData => $this->lineOf($other, $names))
                ->values()
                ->all(),
        );
    }

    /**
     * The task of another agent as one line.
     *
     * @param  Task  $task
     * @param  Collection<string, string>  $names
     * @return CurrentTaskLineData
     */
    private function lineOf(Task $task, Collection $names): CurrentTaskLineData
    {
        $agentName = $names->get(self::holderIdOf($task), '');

        $href = $this->addressOf($task);

        return new CurrentTaskLineData(
            $task->id,
            $agentName,
            $task->number,
            $task->title,
            $href,
            self::startedAtOf($task),
        );
    }

    /**
     * When the task was started, as the page reads it; none for one started before the journal kept it.
     *
     * @param  Task  $task
     * @return Option<string>
     */
    private static function startedAtOf(Task $task): Option
    {
        return $task->started_at->map(static fn (string $at): string => Carbon::parse($at)->toIso8601String());
    }

    /**
     * Where the task opens beside the chat.
     */
    private function addressOf(Task $task): string
    {
        return route('chats.tasks.show', [
            'inbox' => $this->request->recordId(),
            'record' => $task->id,
        ]);
    }
}
