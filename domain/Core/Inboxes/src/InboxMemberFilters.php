<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Core\Inboxes\Models\InboxMember;
use Override;

/**
 * Which members of which inbox to read.
 *
 * @extends ResourceFilters<InboxMember>
 */
final readonly class InboxMemberFilters extends ResourceFilters
{
    /**
     * The newest active inbox shared by each actor and the actor paired with it.
     *
     * @param  array<string, string>  $companions  the companion actor id by actor id
     * @return self
     */
    public static function newestShared(array $companions): self
    {
        return new self()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->newestShared($companions));
    }

    /**
     * The members of the given inboxes.
     *
     * @param  string|list<string>  $inboxId
     * @return self
     */
    public static function inInbox(string|array $inboxId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->inInbox($inboxId));
    }

    /**
     * The membership of each named actor in their oldest inbox that has a user.
     *
     * @param  list<string>  $actorIds
     * @return self
     */
    public static function oldestWithUsers(array $actorIds): self
    {
        return new self()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query
            ->whereIn('inbox_members.actor_id', $actorIds)->oldestWithUsers());
    }

    /**
     * Keeps the memberships outside the given inbox.
     */
    public function outsideInbox(string $inboxId): self
    {
        return $this->where(
            static fn (ModelQuery $query): ModelQuery => $query->where('inbox_members.inbox_id', '!=', $inboxId),
        );
    }

    /**
     * The oldest inbox with a user for each member of this inbox.
     *
     * @param  string  $inboxId
     * @param  list<string>  $exceptActorIds
     * @return self
     */
    public static function oldestWithUsersForMembersOf(string $inboxId, array $exceptActorIds): self
    {
        return new self()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query
            ->forMembersOf($inboxId, $exceptActorIds)->oldestWithUsers());
    }

    /**
     * Keeps the named actors who can write in the inbox.
     *
     * @param  list<string>  $actorIds
     * @return self
     */
    public function writersAmong(array $actorIds): self
    {
        return $this->whereBounded(static fn (ModelQuery $query): ModelQuery => $query
            ->whereIn('actor_id', $actorIds)->withFullAccess());
    }

    /**
     * The one who joined first first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->joinedFirst());
    }
}
