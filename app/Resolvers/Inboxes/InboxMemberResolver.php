<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\StoredActor;
use App\Inboxes\Models\InboxMember;
use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Inboxes\Generated\InboxMemberResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The InboxMember records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in InboxMemberResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<InboxMember>
 *
 * @method static InboxMemberResolver<InboxMember> & RecordResolver<InboxMember> oneById(string $id)
 * @method static InboxMemberResolver<Option<InboxMember>> & OptionResolver<InboxMember> optionalById(string $id)
 * @method static InboxMemberResolver<Collection<int, InboxMember>> & CollectionResolver<InboxMember> manyById(string ...$ids)
 * @method static InboxMemberResolver<LengthAwarePaginator<int, InboxMember>> & PaginatorResolver<InboxMember> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<InboxMember, InboxMemberResolver<InboxMember> & RecordResolver<InboxMember>, InboxMemberResolver<Option<InboxMember>> & OptionResolver<InboxMember>, InboxMemberResolver<Collection<int, InboxMember>> & CollectionResolver<InboxMember>, InboxMemberResolver<LengthAwarePaginator<int, InboxMember>> & PaginatorResolver<InboxMember>> activeFor(string $inboxId, ActorReference $actor)
 * @method static ScopedRecordSelection<InboxMember, InboxMemberResolver<InboxMember> & RecordResolver<InboxMember>, InboxMemberResolver<Option<InboxMember>> & OptionResolver<InboxMember>, InboxMemberResolver<Collection<int, InboxMember>> & CollectionResolver<InboxMember>, InboxMemberResolver<LengthAwarePaginator<int, InboxMember>> & PaginatorResolver<InboxMember>> active(string $inboxId, ActorReference $actor)
 * @method static InboxMemberResolver<list<string>> activeIdsAmong(list<string> $ids)
 * @method static InboxMemberResolver<list<string>> attachedInboxIdsAmong(ActorReference $actor, list<string> $ids)
 * @method static InboxMemberResolver<list<ActorReference>> activeActorsFor(string $inboxId)
 * @method static InboxMemberResolver<list<ActorReference>> attachedTo(list<string> $ids, class-string<StoredActor> $actorClass)
 * @method static InboxMemberResolver<bool> isAttached(string $inboxId, ActorReference $actor)
 * @method static InboxMemberResolver<bool> hasActiveUserIn(string $inboxId)
 * @method static InboxMemberResolver<list<string>> activeInboxIdsFor(ActorReference $actor)
 * @method static InboxMemberResolver<list<string>> activeInboxIdsAmong(ActorReference $actor, list<string> $ids)
 */
class InboxMemberResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use InboxMemberResolverMakers<T>
     */
    use InboxMemberResolverMakers;

    /**
     * The memberships still attached: those whose actor has not left the inbox.
     */
    public function attached(): static
    {
        return $this->within(new PredicateScope('active'));
    }

    /**
     * The actor's active membership of the inbox.
     *
     * @return ScopedRecordSelection<InboxMember, InboxMemberResolver<InboxMember> & RecordResolver<InboxMember>, InboxMemberResolver<Option<InboxMember>> & OptionResolver<InboxMember>, InboxMemberResolver<Collection<int, InboxMember>> & CollectionResolver<InboxMember>, InboxMemberResolver<LengthAwarePaginator<int, InboxMember>> & PaginatorResolver<InboxMember>>
     */
    protected static function scopeActiveFor(string $inboxId, ActorReference $actor): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->active()->ofInbox($inboxId)->ownedBy($actor));
    }

    /**
     * The actor's active membership of the inbox; none when it is not attached.
     *
     * @return ScopedRecordSelection<InboxMember, InboxMemberResolver<InboxMember> & RecordResolver<InboxMember>, InboxMemberResolver<Option<InboxMember>> & OptionResolver<InboxMember>, InboxMemberResolver<Collection<int, InboxMember>> & CollectionResolver<InboxMember>, InboxMemberResolver<LengthAwarePaginator<int, InboxMember>> & PaginatorResolver<InboxMember>>
     */
    protected static function scopeActive(string $inboxId, ActorReference $actor): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->active()->ownedBy($actor)->ofInbox($inboxId));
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

        return array_values($query->active()->ownedBy($actor)->ofInboxes($ids)->pluck('inbox_id')->all());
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
        $members = $query->active()->ofInbox($inboxId)->oldestFirst()->get();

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
            ->ofInboxes($inboxIds)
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
        return $query->active()->ownedBy($actor)->ofInbox($inboxId)->exists();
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
        return $query->ofInbox($inboxId)->active()->ofActorType(User::storedType())->exists();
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
        $memberships = $query->active()->ownedBy($actor)->ofInboxes($ids);

        return self::idsOf($memberships->pluck('inbox_id')->all());
    }
}
