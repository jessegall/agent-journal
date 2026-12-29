<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\PageMemory;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Http\Attributes\DataResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Events\StartedAgentAddedEvent;
use Domain\Chat\Events\StartedAgentGoneEvent;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentsAtWork;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Tasks\Dto\ChatFocus;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskFocusReader;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Reads which tasks the agents of a chat have in focus: its member agents and the child agents started in it.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatFocusReader
{
    public function __construct(
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private AgentsAtWork $atWork,
        private DriverRunStore $runs,
        private TaskFocusReader $focus,
        private PageMemory $page,
    ) {}

    /**
     * The focus of each task in focus, by the id of the task, the newest focus first.
     *
     * @param  string  $inboxId
     * @return array<string, ChatFocus>
     */
    public function focusIn(string $inboxId): array
    {
        return $this->page->remember(self::class.'.focus.'.$inboxId, fn (): array => $this->readFocusIn($inboxId));
    }

    /**
     * The broadcasts after which the focus is read again: a task of one of the agents changes, or a turn of one that has
     * a started task, or the chat gets or loses an agent.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function changeEventsIn(string $inboxId): array
    {
        $agentIds = [...$this->childIdsIn($inboxId), ...$this->memberIdsIn($inboxId)];
        $agents = array_map(RecordReference::toActor(...), $agentIds);
        $holders = $this->startedIn($inboxId)->keys()->map(RecordReference::toActor(...))->values()->all();

        return [
            ...DataResolver::broadcastNamesAt(
                [InboxEvent::class, StartedAgentAddedEvent::class, StartedAgentGoneEvent::class],
                [RecordReference::to(Inbox::class, $inboxId)],
            ),
            ...DataResolver::broadcastNamesAt([TaskEvent::class], $agents),
            ...DataResolver::broadcastNamesAt([DriverRunShownEvent::class], $holders),
        ];
    }

    /**
     * That focus, read from the store.
     *
     * @param  string  $inboxId
     * @return array<string, ChatFocus>
     */
    private function readFocusIn(string $inboxId): array
    {
        $tasks = $this->withoutThoseAtRest($inboxId, $this->startedIn($inboxId));
        $workingIds = $this->workingAmong($tasks->keys()->values()->all());
        $focus = [];

        foreach ($tasks as $actorId => $task) {
            $focus[$task->id] = new ChatFocus(
                since: $task->started_at->map(static fn (string $at): string => Carbon::parse($at)->toIso8601String()),
                isWorking: in_array($actorId, $workingIds, true),
            );
        }

        return $focus;
    }

    /**
     * The task each agent of the chat started last, by the actor id of the agent; also of one that is at rest.
     *
     * @param  string  $inboxId
     * @return Collection<string, covariant Task>
     */
    private function startedIn(string $inboxId): Collection
    {
        return $this->page->remember(
            self::class.'.started.'.$inboxId,
            fn (): Collection => $this->focus->focusOfEach([
                ...$this->childIdsIn($inboxId),
                ...$this->memberIdsIn($inboxId),
            ]),
        );
    }

    /**
     * The tasks without those of a child agent that does nothing more: it can end while its task still stands as started.
     *
     * @param  string  $inboxId
     * @param  Collection<string, covariant Task>  $tasks  by the actor id of their holder
     * @return Collection<string, covariant Task>
     */
    private function withoutThoseAtRest(string $inboxId, Collection $tasks): Collection
    {
        $holderIds = array_values(array_intersect($tasks->keys()->all(), $this->childIdsIn($inboxId)));

        if ($holderIds === []) {
            return $tasks;
        }

        $agentIds = $this->agents->findMany(AgentFilters::forActors($holderIds), $this->atWork)->keys()->values()->all();
        $atWorkIds = $this->agents->findMany(AgentFilters::all()->only($agentIds), new ActorIds());

        return $tasks->except(array_diff($holderIds, $atWorkIds));
    }

    /**
     * Those of the actors with a turn that runs now.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function workingAmong(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        return $this->runs
            ->findMany(DriverRunFilters::byActors($actorIds)->working())
            ->map(static fn (DriverRunContract $run): string => $run->actorId)
            ->values()
            ->all();
    }

    /**
     * The actors of the agents in the chat.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function memberIdsIn(string $inboxId): array
    {
        return $this->page->remember(self::class.'.members.'.$inboxId, function () use ($inboxId): array {
            foreach ($this->inboxes->findFirst(InboxFilters::all()->withMembers()->only($inboxId)) as $inbox) {
                return $this->agents->findMany(AgentFilters::forActors($inbox->memberActorIds()), new ActorIds());
            }

            return [];
        });
    }

    /**
     * The actors of the child agents started in the chat. Only their ids are read, as a chat can have started hundreds.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function childIdsIn(string $inboxId): array
    {
        $filters = AgentFilters::startedIn(InboxSubject::of($inboxId));

        return $this->page->remember(
            self::class.'.children.'.$inboxId,
            fn (): array => $this->agents->findMany($filters, new ActorIds()),
        );
    }
}