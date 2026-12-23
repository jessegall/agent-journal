<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Resolvers;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Events\SubagentWorkEvent;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Tasks\Data\CurrentTaskData;
use Domain\Tasks\Data\CurrentTaskLineData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEvent;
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
     * The names of the agents in the chat by their actor.
     *
     * @var Collection<string, string>
     */
    private Collection $memberNames;

    /**
     * The names of the subagents started in the chat by their actor.
     *
     * @var Collection<string, string>
     */
    private Collection $subagentNames;

    public function __construct(private readonly ChatRequest $request, private readonly AgentsApi $agents) {}

    /**
     * The task and those of the others; none while the agent of the chat has no started task.
     *
     * @return Option<CurrentTaskData>
     */
    #[Override]
    public function resolve(): Option
    {
        $memberNames = $this->memberNames();
        $names = $this->subagentNames()->merge($memberNames);
        $tasks = self::currentTasksOf($names->keys()->values()->all());

        // While only subagents work, the newest of their tasks leads the card, so their work always shows.
        $current = $tasks->first(static fn (Task $task): bool => $memberNames->has(self::holderIdOf($task)))
            ?? $tasks->first();

        return Option::fromValue($current)->map(
            fn (Task $task): CurrentTaskData => $this->dataOf($task, $tasks->reject($task->is(...)), $names),
        );
    }

    /**
     * The broadcasts after which the task is read again: a task of one of the agents changes, or the chat gets another
     * agent.
     *
     * @return list<string>
     */
    public function reloadEvents(): array
    {
        $agents = $this->subagentNames()->merge($this->memberNames())->keys()->map(
            static fn (string $actorId): RecordReference => new RecordReference('actor', $actorId),
        );

        return [
            ...DataResolver::broadcastNamesAt(
                [InboxEvent::class, SubagentWorkEvent::class],
                [$this->request->place()],
            ),
            ...DataResolver::broadcastNamesAt([TaskEvent::class], $agents->values()->all()),
        ];
    }

    /**
     * The names of the agents in the chat, read once for the request.
     *
     * @return Collection<string, string>
     */
    private function memberNames(): Collection
    {
        return $this->memberNames ??= $this->agents
            ->findMany(AgentFilters::forActors($this->request->record()->memberActorIds()))
            ->pluck('name', 'actorId');
    }

    /**
     * The names of the subagents started in the chat, read once for the request.
     *
     * @return Collection<string, string>
     */
    private function subagentNames(): Collection
    {
        return $this->subagentNames ??= $this->agents
            ->findMany(AgentFilters::startedIn($this->request->runSubject()))
            ->pluck('name', 'actorId');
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
        $agentName = $names->get(self::holderIdOf($task), '');

        return new CurrentTaskData(
            key: $task->id,
            agentName: $agentName,
            number: $task->number,
            title: $task->title,
            href: $this->addressOf($task),
            startedAt: self::startedAtOf($task),
            others: $this->linesOf($others, $names),
        );
    }

    /**
     * The tasks of the other agents, as many as show, each as one line.
     *
     * @param  Collection<int, Task>  $others
     * @param  Collection<string, string>  $names
     * @return list<CurrentTaskLineData>
     */
    private function linesOf(Collection $others, Collection $names): array
    {
        $shown = $others->take(self::OTHERS_SHOWN);

        return $shown->map($this->lineOf(?, $names))->values()->all();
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

        return new CurrentTaskLineData(
            $task->id,
            $agentName,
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
