<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\StoredActor;
use App\Inboxes\Models\InboxMember;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The InboxMember records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, InboxMember>
 *
 * @method InboxMemberResolver one(string $id)
 * @method InboxMemberResolver option(string $id)
 * @method InboxMemberResolver collection(string ...$ids)
 * @method InboxMemberResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection activeFor(string $inboxId, ActorReference $actor)
 * @method InboxMemberResolver activeIdsAmong(list $ids)
 * @method InboxMemberResolver attachedInboxIdsAmong(ActorReference $actor, list $ids)
 * @method InboxMemberResolver activeActorsFor(string $inboxId)
 * @method InboxMemberResolver attachedTo(list $ids, class-string $actorClass)
 * @method InboxMemberResolver isAttached(string $inboxId, ActorReference $actor)
 * @method InboxMemberResolver hasActiveUserIn(string $inboxId)
 * @method InboxMemberResolver activeInboxIdsFor(ActorReference $actor)
 * @method InboxMemberResolver activeInboxIdsAmong(ActorReference $actor, list $ids)
 */
class InboxMemberResolver extends ModelResolver
{
    /**
     * @return class-string<InboxMember>
     */
    public static function modelClass(): string
    {
        return InboxMember::class;
    }

    /**
     * The active memberships: those whose actor has not left the inbox.
     */
    public function active(): static
    {
        return $this->within(new PredicateScope('active'));
    }

    /**
     * The actor's active membership of the inbox.
     *
     * @return ScopedRecordSelection<InboxMember>
     */
    protected static function scopeActiveFor(string $inboxId, ActorReference $actor): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->active()->forInbox($inboxId)->ownedBy($actor));
    }

    /**
     * Which of these membership rows are still active.
     *
     * @param  list<string>  $ids
     * @return InboxMemberResolver<list<string>>
     */
    protected static function scopeActiveIdsAmong(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readActiveIdsAmong($query, $ids));
    }

    /**
     * @param  JournalBuilder<InboxMember>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readActiveIdsAmong(JournalBuilder $query, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return array_values($query->active()->whereKey($ids)->pluck('id')->all());
    }

    /**
     * Which of these inboxes the actor is attached to now.
     *
     * @param  list<string>  $ids
     * @return InboxMemberResolver<list<string>>
     */
    protected static function scopeAttachedInboxIdsAmong(ActorReference $actor, array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAttachedInboxIdsAmong($query, $actor, $ids));
    }

    /**
     * @param  JournalBuilder<InboxMember>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readAttachedInboxIdsAmong(JournalBuilder $query, ActorReference $actor, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return array_values($query->active()->ownedBy($actor)->forInboxes($ids)->pluck('inbox_id')->all());
    }

    /**
     * The actors attached to the inbox now.
     *
     * @return InboxMemberResolver<list<ActorReference>>
     */
    protected static function scopeActiveActorsFor(string $inboxId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readActiveActorsFor($query, $inboxId));
    }

    /**
     * @param  JournalBuilder<InboxMember>  $query
     * @return list<ActorReference>
     */
    private static function readActiveActorsFor(JournalBuilder $query, string $inboxId): array
    {
        $members = $query->active()->forInbox($inboxId)->oldestFirst()->get();

        $actors = $members->map(
            fn (InboxMember $member) => ActorReference::fromStored($member->actor_type, $member->actor_id),
        );

        return array_values($actors->all());
    }

    /**
     * The actors of one class attached to any of the inboxes now, each once.
     *
     * @param  list<string>  $ids
     * @param  class-string<StoredActor>  $actorClass
     * @return InboxMemberResolver<list<ActorReference>>
     */
    protected static function scopeAttachedTo(array $ids, string $actorClass): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAttachedTo($query, $ids, $actorClass));
    }

    /**
     * @param  JournalBuilder<InboxMember>  $query
     * @param  list<string>  $inboxIds
     * @param  class-string<StoredActor>  $actorClass
     * @return list<ActorReference>
     */
    private static function readAttachedTo(JournalBuilder $query, array $inboxIds, string $actorClass): array
    {
        $type = ActorReference::storedTypeOf($actorClass);

        $actorIds = $query
            ->active()
            ->forInboxes($inboxIds)
            ->ofActorType($type)
            ->inJoinOrder()
            ->pluck('actor_id')
            ->unique()
            ->all();

        $identities = array_map(fn (string $actorId) => ActorReference::fromStored($type, $actorId), $actorIds);

        return array_values($identities);
    }

    /**
     * Whether the actor is attached to the inbox now.
     *
     * @return InboxMemberResolver<bool>
     */
    protected static function scopeIsAttached(string $inboxId, ActorReference $actor): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsAttached($query, $inboxId, $actor));
    }

    /**
     * @param  JournalBuilder<InboxMember>  $query
     */
    private static function readIsAttached(JournalBuilder $query, string $inboxId, ActorReference $actor): bool
    {
        return $query->active()->ownedBy($actor)->forInbox($inboxId)->exists();
    }

    /**
     * Whether a user is an active member of the inbox.
     *
     * @return InboxMemberResolver<bool>
     */
    protected static function scopeHasActiveUserIn(string $inboxId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasActiveUserIn($query, $inboxId));
    }

    /**
     * @param  JournalBuilder<InboxMember>  $query
     */
    private static function readHasActiveUserIn(JournalBuilder $query, string $inboxId): bool
    {
        return $query->forInbox($inboxId)->active()->ofActorType(User::storedType())->exists();
    }

    /**
     * The ids of the inboxes the actor is an active member of.
     *
     * @return InboxMemberResolver<list<string>>
     */
    protected static function scopeActiveInboxIdsFor(ActorReference $actor): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readActiveInboxIdsFor($query, $actor));
    }

    /**
     * @param  JournalBuilder<InboxMember>  $query
     * @return list<string>
     */
    private static function readActiveInboxIdsFor(JournalBuilder $query, ActorReference $actor): array
    {
        $inboxIds = $query->active()->ownedBy($actor)->pluck('inbox_id')->all();

        return self::idsOf($inboxIds);
    }

    /**
     * Which of these inboxes the actor is an active member of.
     *
     * @param  list<string>  $ids
     * @return InboxMemberResolver<list<string>>
     */
    protected static function scopeActiveInboxIdsAmong(ActorReference $actor, array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readActiveInboxIdsAmong($query, $actor, $ids));
    }

    /**
     * @param  JournalBuilder<InboxMember>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readActiveInboxIdsAmong(
        JournalBuilder $query,
        ActorReference $actor,
        array $ids,
    ): array {
        $memberships = $query->active()->ownedBy($actor)->forInboxes($ids);

        return self::idsOf($memberships->pluck('inbox_id')->all());
    }
}
