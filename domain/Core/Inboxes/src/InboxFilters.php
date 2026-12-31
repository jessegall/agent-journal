<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * Which inboxes to read, and which facts come with them.
 *
 * @extends ResourceFilters<Inbox>
 */
final readonly class InboxFilters extends ResourceFilters
{
    /**
     * The newest first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->newestFirst());
    }

    /**
     * The inboxes the actor is a member of, the newest first.
     */
    public static function forActor(Actor $actor): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->withMember($actor));
    }

    /**
     * The inboxes one of the actors is a member of, the newest first.
     *
     * @param  list<string>  $actorIds
     * @return self
     */
    public static function forAnyOf(array $actorIds): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->withAnyMember($actorIds));
    }

    /**
     * The inboxes only these two actors are in, the newest first.
     */
    public static function onlyBetween(Actor $actor, Actor $other): self
    {
        return self::all()->whereBounded(
            static fn (ModelQuery $query): ModelQuery => $query->onlyBetween($actor, $other),
        );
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
     * The inboxes the actor may see, the newest first: those it or its user is a member of, those the agents of
     * that user keep among themselves, and every one for the owner of the journal.
     */
    public static function visibleTo(Actor $actor): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->visibleTo($actor));
    }

    /**
     * The chats the actor may see: the inboxes among those of visibleTo a user is in, without a look at the others.
     */
    public static function chatsVisibleTo(Actor $actor): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->withUsersFor($actor));
    }

    /**
     * Leaves out the chats that an extension keeps out of the lists.
     */
    public function listed(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->listed());
    }

    /**
     * Only the inboxes a user is in: what agents say among themselves is work, and no chat of anybody.
     */
    public function withUsers(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->withUsers());
    }

    /**
     * The inboxes the actor takes part in, and does not only read along.
     */
    public static function writableBy(Actor $actor): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->withWriter($actor));
    }

    /**
     * The inboxes whose name, members and settings the actor may change.
     */
    public static function changeableBy(Actor $actor): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->changeableBy($actor));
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
     * Keeps the inboxes in which nobody but these actors takes part.
     *
     * @param  list<string>  $actorIds
     * @return self
     */
    public function withNobodyBut(array $actorIds): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->withNobodyBut($actorIds));
    }

    /**
     * Orders the inboxes with the given ids first, then each group newest first.
     *
     * @param  list<string>  $ids
     * @return self
     */
    public function prioritizingIds(array $ids): self
    {
        $encodedIds = json_encode($ids, JSON_THROW_ON_ERROR);

        return $this->inOrder(
            static fn (ModelQuery $query): ModelQuery => $query->prioritizingIds($encodedIds)->newestFirst(),
        );
    }

    /**
     * Orders the inboxes by their newest message, the last written first; one without a message stands last.
     */
    public function lastWrittenFirst(): self
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->lastWrittenFirst());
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
     * Keeps the inbox the message stands in.
     */
    public function holdingMessage(string $messageId): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->holdingMessage($messageId));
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
     * Keeps the inboxes whose label holds the words, or the name of a member other than the viewer.
     */
    public function labelOrMemberContains(string $words, Actor $viewer): self
    {
        return $this->where(self::whereLabelOrMember(?, $words, $viewer));
    }

    /**
     * Gives each inbox with the actors in it.
     */
    public function withMembers(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->withSelectedMembers());
    }

    /**
     * Gives each inbox with when something was last written in it.
     */
    public function withLastWrittenAt(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->withLastWrittenAt());
    }

    /**
     * Gives each inbox with how many of its messages the actor has not read; zero for one the actor is not in.
     */
    public function withUnreadCount(Actor $actor): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->withUnreadCount($actor));
    }

    /**
     * Narrows the inboxes to those whose label or a member holds the words.
     *
     * @param  ModelQuery<Inbox>  $query
     * @param  string  $words
     * @param  Actor  $viewer
     * @return ModelQuery<Inbox>
     */
    private static function whereLabelOrMember(ModelQuery $query, string $words, Actor $viewer): ModelQuery
    {
        return $query->where(self::labelOrMember(?, $words, $viewer));
    }

    /**
     * The inboxes whose label holds the words, or a member's name does.
     *
     * @param  ModelQuery<Inbox>  $either
     * @param  string  $words
     * @param  Actor  $viewer
     * @return ModelQuery<Inbox>
     */
    private static function labelOrMember(ModelQuery $either, string $words, Actor $viewer): ModelQuery
    {
        return $either->containingWords($words)->orWhere(self::memberNamed(?, $words, $viewer));
    }

    /**
     * The inboxes with a member named after the words.
     *
     * @param  ModelQuery<Inbox>  $member
     * @param  string  $words
     * @param  Actor  $viewer
     * @return ModelQuery<Inbox>
     */
    private static function memberNamed(ModelQuery $member, string $words, Actor $viewer): ModelQuery
    {
        return $member->withMemberNamed($words, $viewer);
    }
}
