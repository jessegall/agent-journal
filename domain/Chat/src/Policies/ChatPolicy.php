<?php

declare(strict_types=1);

namespace Domain\Chat\Policies;

use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\JournalOwners;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Decides who may see a chat: its members, and the owner of the journal, who reads along until they take part. A
 * conversation of agents alone has no user among them, and opens from the chat of one of them.
 */
final readonly class ChatPolicy
{
    public function __construct(
        private CurrentActor $current,
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private JournalOwners $owners,
    ) {}

    /**
     * Whether the acting user may see the chat.
     */
    public function view(string $chatId): bool
    {
        return $this->visibleAmong([$chatId]) !== [];
    }

    /**
     * The existing chats the acting user may view, in the requested order.
     *
     * @param  list<string>  $chatIds
     * @return list<string>
     */
    public function visibleAmong(array $chatIds): array
    {
        if ($chatIds === []) {
            return [];
        }

        $filters = InboxFilters::all()->withMembers()->only($chatIds);
        $chats = $this->inboxes->findMany($filters);
        $viewer = $this->current->actor();
        $members = $chats->map(static fn (InboxContract $chat): array => $chat->memberActorIds());
        $others = $members->filter(
            static fn (array $ids): bool => $ids !== [] && ! in_array($viewer->actorId(), $ids, true),
        );

        if ($others->isEmpty() || $this->owners->includes($viewer)) {
            return $chats->keys()->all();
        }

        $actorIds = $others->flatten()->unique()->values()->all();
        $agentFilters = AgentFilters::forActors($actorIds);
        $agentIds = $this->agents->findMany($agentFilters)->pluck('actorId')->all();
        $private = $others->filter(static fn (array $ids): bool => array_diff($ids, $agentIds) !== []);

        return $chats->except($private->keys()->all())->keys()->all();
    }

    /**
     * Whether the acting user may change the chat: write in it, react, stop its agent or give it other settings.
     */
    public function write(string $chatId): bool
    {
        return $this->inboxes->findMany(InboxFilters::writableBy($this->current->actor())->only($chatId))->isNotEmpty();
    }
}
