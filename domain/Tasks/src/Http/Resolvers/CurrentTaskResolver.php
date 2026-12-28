<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Events\StartedAgentAddedEvent;
use Domain\Chat\Events\StartedAgentGoneEvent;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentsAtWork;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Tasks\Data\CurrentTaskData;
use Domain\Tasks\Data\CurrentTaskLineData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads which task the agent of the chat works on now: the started one it last started or wrote on. What its child
 * agents and the other agents of the chat work on stands with it.
 *
 * @implements PageResolver<Option<CurrentTaskData>>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class CurrentTaskResolver implements PageResolver
{
    /**
     * The most started tasks looked at.
     */
    private const int TASKS_READ = 100;

    /**
     * The most tasks of other agents shown.
     */
    private const int OTHERS_SHOWN = 3;

    /**
     * The actors of the agents in the chat, read once for the request.
     *
     * @var list<string>
     */
    private array $memberIds {
        get => $this->memberIds ??= $this->agents->findMany(
            AgentFilters::forActors($this->request->record()->memberActorIds()),
            new ActorIds(),
        );
    }

    /**
     * The actors of the child agents started in the chat, read once for the request. Only their ids are read, as a chat
     * can have started hundreds.
     *
     * @var list<string>
     */
    private array $childIds {
        get => $this->childIds ??= $this->agents->findMany(
            AgentFilters::startedIn($this->request->runSubject()),
            new ActorIds(),
        );
    }

    public function __construct(
        private readonly ChatRequest $request,
        private readonly AgentsApi $agents,
        private readonly ActorNameReader $names,
        private readonly AgentsAtWork $atWork,
    ) {}

    /**
     * The task and those of the others; none while the agent of the chat has no started task.
     *
     * @return Option<CurrentTaskData>
     */
    #[Override]
    public function resolve(): Option
    {
        $memberIds = $this->memberIds;
        $tasks = $this->withoutThoseAtRest(self::currentTasksOf([...$this->childIds, ...$memberIds]));

        // While only child agents work, the newest of their tasks leads the card, so their work always shows.
        $current = $tasks->first(
            static fn (Task $task): bool => in_array(self::holderIdOf($task), $memberIds, true),
            $tasks->first(),
        );

        return Option::fromValue($current)->map(
            fn (Task $task): CurrentTaskData => $this->dataOf($task, $tasks->reject($task->is(...))),
        );
    }

    /**
     * The broadcasts after which the task is read again: a task of one of the agents changes, or the chat gets or loses
     * an agent.
     *
     * @return list<string>
     */
    public function reloadEvents(): array
    {
        $agents = array_map(RecordReference::toActor(...), [...$this->childIds, ...$this->memberIds]);

        return [
            ...DataResolver::broadcastNamesAt(
                [InboxEvent::class, StartedAgentAddedEvent::class, StartedAgentGoneEvent::class],
                [$this->request->place()],
            ),
            ...DataResolver::broadcastNamesAt([TaskEvent::class], $agents),
        ];
    }

    /**
     * The tasks without those of a child agent that does nothing more: it can end while its task still stands as started.
     *
     * @param  Collection<int, Task>  $tasks
     * @return Collection<int, Task>
     */
    private function withoutThoseAtRest(Collection $tasks): Collection
    {
        $holderIds = array_values(array_intersect($tasks->map(self::holderIdOf(...))->all(), $this->childIds));

        if ($holderIds === []) {
            return $tasks;
        }

        $agentIds = $this->agents->findMany(AgentFilters::forActors($holderIds), $this->atWork)->keys()->values()->all();
        $workingIds = $this->agents->findMany(AgentFilters::all()->only($agentIds), new ActorIds());
        $restingIds = array_diff($holderIds, $workingIds);

        return $tasks->reject(static fn (Task $task): bool => in_array(self::holderIdOf($task), $restingIds, true))->values();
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
            ->forWorkLine()
            ->get()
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
        return $task->holder_actor_id->get();
    }

    /**
     * When its holder last started the task or wrote on it.
     */
    private static function workedOnAt(Task $task): Carbon
    {
        $startedAt = $task->started_at->map(Carbon::parse(...))->getOrElse($task->created_at);

        return Option::fromValue($task->getAttribute('holder_wrote_at'))
            ->map(static fn (Carbon $wroteAt): Carbon => $wroteAt->max($startedAt))
            ->getOrElse($startedAt);
    }

    /**
     * The task as it shows, with those of the others below it.
     *
     * @param  Task  $task
     * @param  Collection<int, Task>  $others
     * @return CurrentTaskData
     */
    private function dataOf(Task $task, Collection $others): CurrentTaskData
    {
        $shown = $others->take(self::OTHERS_SHOWN);
        $names = $this->names->namesOf(array_map(self::holderIdOf(...), [$task, ...$shown]));

        return new CurrentTaskData(
            key: $task->id,
            agentName: $names[self::holderIdOf($task)],
            number: $task->number,
            title: $task->title,
            href: $this->addressOf($task),
            startedAt: self::startedAtOf($task),
            others: $shown->map($this->lineOf(?, $names))->values()->all(),
        );
    }

    /**
     * The task of another agent as one line.
     *
     * @param  Task  $task
     * @param  array<string, string>  $names
     * @return CurrentTaskLineData
     */
    private function lineOf(Task $task, array $names): CurrentTaskLineData
    {
        return new CurrentTaskLineData(
            $task->id,
            $names[self::holderIdOf($task)],
            $task->number,
            $task->title,
            $this->addressOf($task),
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
