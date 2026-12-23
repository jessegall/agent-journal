<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Expression;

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
     * The inboxes the actors own, the newest first.
     *
     * @param  list<string>  $actorIds
     * @return self
     */
    public static function ownedBy(array $actorIds): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->ownedBy($actorIds));
    }

    /**
     * The inboxes the actor may see, the newest first: those it is a member of, and every one for the owner of the
     * journal.
     */
    public static function visibleTo(Actor $actor): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->visibleTo($actor));
    }

    /**
     * The inboxes the actor takes part in, and does not only read along.
     */
    public static function writableBy(Actor $actor): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->withWriter($actor));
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
     * Keeps the inboxes this actor is a member of too.
     */
    public function alsoWith(Actor $actor): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->withMember($actor));
    }

    /**
     * Keeps the inboxes selected by an id subquery.
     */
    public function matchingIds(Builder $ids): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->whereIn('inboxes.id', $ids));
    }

    /**
     * Orders the inboxes selected by an id subquery first, then each group newest first.
     */
    public function prioritizingIds(Builder $ids): self
    {
        return $this->inOrder(
            static fn (ModelQuery $query): ModelQuery => $query->prioritizingIds($ids)->newestFirst(),
        );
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
        $members = new Expression(
            "coalesce(jsonb_agg(to_jsonb(inbox_members) order by inbox_members.id), '[]'::jsonb)",
        );

        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query
            ->withAggregate('members as selected_members', $members)
            ->withCasts(['selected_members' => 'array']));
    }

    /**
     * Gives each inbox with how many of its messages the actor has not read.
     */
    public function withUnreadCount(Actor $actor): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->withUnreadCount($actor));
    }
}
