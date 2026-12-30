<?php

declare(strict_types=1);

namespace Domain\Chat\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Domains\PageMemory;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Asks Inboxes who may see a chat, write in it and change it, for the pages, files and menus of the chat.
 */
#[Scoped]
final readonly class ChatPolicy
{
    public function __construct(
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private PageMemory $page,
        private UserPermissions $permissions,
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
     * The existing chats among the ids that the viewer may read, with their members.
     *
     * @param  Actor  $viewer
     * @param  list<string>  $ids
     * @return Collection<string, covariant InboxContract>
     */
    public function visibleInboxes(Actor $viewer, array $ids): Collection
    {
        $chatIds = array_values(array_filter($ids, self::hasId(...)));

        if ($chatIds === []) {
            return new Collection();
        }

        $filters = $this->seenBy($viewer);

        return $this->inboxes->findMany($filters->withMembers()->only($chatIds));
    }

    /**
     * Whether the acting user may rename or delete the chat, or give it other settings.
     */
    public function update(string $chatId): bool
    {
        if (! self::hasId($chatId)) {
            return false;
        }

        $actor = $this->current->actor();
        $filters = $this->changedBy($actor);

        return $this->inboxes->exists($filters->only($chatId));
    }

    /**
     * Whether the acting user takes part in the chat: may write in it, react or stop its agent.
     */
    public function write(string $chatId): bool
    {
        return $this->isWritableTo($this->current->actor(), $chatId);
    }

    /**
     * Whether the viewer takes part in the chat and does not only read along in it.
     */
    public function isWritableTo(Actor $viewer, string $chatId): bool
    {
        if (! self::hasId($chatId)) {
            return false;
        }

        $filters = $this->writableTo($viewer)->only($chatId);
        $name = "may-write:{$viewer->actorId()}:{$chatId}";

        return $this->page->remember($name, fn (): bool => $this->inboxes->exists($filters));
    }

    /**
     * The existing chats among the ids that the acting user may write in, in the requested order.
     *
     * @param  list<string>  $chatIds
     * @return list<string>
     */
    public function writableAmong(array $chatIds): array
    {
        $withId = array_values(array_filter($chatIds, self::hasId(...)));

        if ($withId === []) {
            return [];
        }

        $writable = $this->inboxes->findMany($this->writableTo($this->current->actor())->only($withId));

        return array_keys($writable->all());
    }

    /**
     * The chats the viewer may write in: every chat for a user.
     */
    private function writableTo(Actor $viewer): InboxFilters
    {
        return $this->writtenIn($viewer);
    }

    /**
     * Whether an id has a value.
     */
    private static function hasId(string $id): bool
    {
        return Option::fromValue(trim($id))->isDefined();
    }

    /**
     * The chats the viewer sees.
     */
    private function seenBy(Actor $viewer): InboxFilters
    {
        if ($this->permissions->coversAll($viewer)) {
            return InboxFilters::all();
        }

        return InboxFilters::visibleTo($viewer);
    }

    /**
     * The chats the actor changes.
     */
    private function changedBy(Actor $actor): InboxFilters
    {
        if ($this->permissions->coversAll($actor)) {
            return InboxFilters::all();
        }

        return InboxFilters::changeableBy($actor);
    }

    /**
     * The chats the viewer writes in.
     */
    private function writtenIn(Actor $viewer): InboxFilters
    {
        if ($this->permissions->coversAll($viewer)) {
            return InboxFilters::all();
        }

        return InboxFilters::writableBy($viewer);
    }
}
