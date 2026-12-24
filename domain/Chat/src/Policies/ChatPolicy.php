<?php

declare(strict_types=1);

namespace Domain\Chat\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\Option;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Support\Collection;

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
     * Whether the viewer may see the chat.
     */
    public function isVisibleTo(Actor $viewer, string $chatId): bool
    {
        return $this->visibleInboxes($viewer, [$chatId])->isNotEmpty();
    }

    /**
     * The chat with its members when it exists and the acting user may see it.
     *
     * @param  string  $chatId
     * @return Option<InboxContract>
     */
    public function visibleInbox(string $chatId): Option
    {
        return Option::fromValue($this->visibleInboxes($this->current->actor(), [$chatId])->first());
    }

    /**
     * The existing chats the acting user may view, in the requested order.
     *
     * @param  list<string>  $chatIds
     * @return list<string>
     */
    public function visibleAmong(array $chatIds): array
    {
        return array_keys($this->visibleInboxes($this->current->actor(), $chatIds)->all());
    }

    /**
     * The existing chats among the ids that the viewer may read, with members and agents read in batches.
     *
     * @param  Actor  $viewer
     * @param  list<string>  $ids
     * @return Collection<string, covariant InboxContract>
     */
    public function visibleInboxes(Actor $viewer, array $ids): Collection
    {
        $ids = array_values(array_filter($ids, self::hasId(...)));

        if ($ids === []) {
            return new Collection();
        }

        $chats = $this->inboxes->findMany(InboxFilters::all()->withMembers()->only($ids));
        $members = $chats->map(static fn (InboxContract $chat): array => $chat->memberActorIds());

        $others = $members->filter(
            static fn (array $actorIds): bool => $actorIds !== [] && ! in_array($viewer->actorId(), $actorIds, true),
        );

        if ($others->isEmpty() || $this->owners->includes($viewer)) {
            return $chats;
        }

        $actorIds = $others->flatten()->unique()->values()->all();
        $agentIds = $this->agents->findMany(AgentFilters::forActors($actorIds))->pluck('actorId')->all();
        $private = $others->filter(static fn (array $actorIds): bool => array_diff($actorIds, $agentIds) !== []);

        return $chats->except($private->keys()->all());
    }

    /**
     * Whether the acting user may change the chat: write in it, react, stop its agent or give it other settings.
     */
    public function write(string $chatId): bool
    {
        if (! self::hasId($chatId)) {
            return false;
        }

        return $this->inboxes->findFirst(InboxFilters::writableBy($this->current->actor())->only($chatId))->isDefined();
    }

    /**
     * Whether an id has a value.
     */
    private static function hasId(string $id): bool
    {
        return Option::fromValue(trim($id))->isDefined();
    }
}
