<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Which inboxes to read, and which facts come with them.
 *
 * @extends ResourceFilters<Inbox>
 */
final readonly class InboxFilters extends ResourceFilters
{
    /**
     * Every inbox, the newest first.
     */
    public static function all(): self
    {
        return new self()->inOrder(static fn (ModelQuery $query): ModelQuery => $query->newestFirst());
    }

    /**
     * The inboxes the actor is a member of, the newest first.
     */
    public static function forActor(Actor $actor): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->withMember($actor));
    }

    /**
     * The active inboxes the actor is a member of and has not hidden, the one it opened last first.
     */
    public static function shownTo(Actor $actor): self
    {
        return new self()
            ->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->shownTo($actor)->notArchived())
            ->inOrder(static fn (ModelQuery $query): ModelQuery => $query->lastOpenedFirst($actor));
    }

    /**
     * The inboxes the actor is a member of, its favorites first, and each of the two newest first.
     */
    public static function favoritesFirst(Actor $actor): self
    {
        return self::forActor($actor)->inOrder(
            static fn (ModelQuery $query): ModelQuery => $query->favoritesFirst($actor),
        );
    }

    /**
     * Keeps the actor's favorites.
     */
    public function favoriteOf(Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->favoriteOf($actor));
    }

    /**
     * Keeps the inboxes this actor is a member of too.
     */
    public function alsoWith(Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->withMember($actor));
    }

    /**
     * Keeps the inboxes one of the actors is a member of too.
     *
     * @param  list<string>  $actorIds
     * @return self
     */
    public function withAnyOf(array $actorIds): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->withAnyMember($actorIds));
    }

    /**
     * Keeps the inboxes the filter shows: the active ones or those in the archive.
     */
    public function matching(ArchiveFilter $filter): self
    {
        return $this->where(static function (ModelQuery $query) use ($filter): void {
            $filter->filter($query);
        });
    }

    /**
     * Keeps the inboxes whose label holds the words; no words keep every one.
     */
    public function labelContains(string $words): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->containingWords($words));
    }

    /**
     * Gives each inbox with the actors in it.
     */
    public function withMembers(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with('members'));
    }

    /**
     * Gives each inbox with how many of its messages the actor has not read.
     */
    public function withUnreadCount(Actor $actor): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->withUnreadCount($actor));
    }

    /**
     * Gives each inbox with whether the actor pinned its tab of it.
     */
    public function withPinned(Actor $actor): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->withPinned($actor));
    }

    /**
     * Gives each inbox with whether it is one of the actor's favorites.
     */
    public function withFavorite(Actor $actor): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->withFavorite($actor));
    }

    /**
     * Gives each inbox with where the actor's tab of it stands.
     */
    public function withTabPosition(Actor $actor): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->withTabPosition($actor));
    }
}
