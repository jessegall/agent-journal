<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Assignments\Exceptions\AssigneeUnavailable;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Messages\Exceptions\InboxUnavailable;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Inboxes\Generated\InboxResolverMakers;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;

/**
 * The Inbox records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in InboxResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<Inbox>
 *
 * @method static InboxResolver<Inbox> & RecordResolver<Inbox> oneById(string $id)
 * @method static InboxResolver<Option<Inbox>> & OptionResolver<Inbox> optionalById(string $id)
 * @method static InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox> manyById(string ...$ids)
 * @method static InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>> named(string $name)
 * @method static ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>> namedForAssignee(AssigneeIdentity $assignee)
 * @method static ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>> addressedTo(InboxMemberGroup $members)
 * @method static ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>> oldestLockedWithExactly(InboxMemberGroup $members)
 * @method static ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>> oldestForwardingFor(ActorReference $actor)
 * @method static ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>> notRemovingWithId(string $inboxId)
 * @method static ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>> namedAmong(list<string> $ids)
 * @method static InboxResolver<Option<Inbox>> sharedWithParentFor(Agent $agent)
 * @method static ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>> namedOnPage(IdListPage $page)
 */
class InboxResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use InboxResolverMakers<T>
     */
    use InboxResolverMakers;

    /**
     * The Inbox records named named.
     *
     * @return ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>>
     */
    protected static function scopeNamed(string $name): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withName($name));
    }

    /**
     * The named inbox an assignment goes to, locked until the transaction ends; one that is gone refuses the assignee.
     *
     * @return ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>>
     */
    protected static function scopeNamedForAssignee(AssigneeIdentity $assignee): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->named()->whereKey($assignee->id))
            ->refusing(AssigneeUnavailable::forActor($assignee));
    }

    /**
     * The inbox the member set's address names; none while no inbox holds it.
     *
     * @return ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>>
     */
    protected static function scopeAddressedTo(InboxMemberGroup $members): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->addressedTo($members));
    }

    /**
     * The oldest inbox whose current members are exactly these, locked for update; none when no inbox has them.
     *
     * @return ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>>
     */
    protected static function scopeOldestLockedWithExactly(InboxMemberGroup $members): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->withExactly($members)
            ->oldestFirst());
    }

    /**
     * The actor's oldest forwarding inbox.
     *
     * @return ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>>
     */
    protected static function scopeOldestForwardingFor(ActorReference $actor): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forwarding()->attachedTo($actor)->oldestFirst());
    }

    /**
     * The inbox when it is not being removed.
     *
     * @return ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>>
     */
    protected static function scopeNotRemovingWithId(string $inboxId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->notRemoving()->whereKey($inboxId));
    }

    /**
     * The named inboxes among these, oldest first.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>>
     */
    protected static function scopeNamedAmong(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->named()->whereKey($ids)->oldestFirst());
    }

    /**
     * The inbox a subagent shares with the agent that dispatched it, opened with the brief; none for an agent no other
     * agent dispatched.
     *
     * @return InboxResolver<Option<Inbox>>
     */
    protected static function scopeSharedWithParentFor(Agent $agent): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readSharedWithParentFor($query, $agent));
    }

    /**
     * @param  JournalBuilder<Inbox>  $query
     * @return Option<Inbox>
     */
    private static function readSharedWithParentFor(JournalBuilder $query, Agent $agent): Option
    {
        if (! $agent->isSubagent()) {
            return None::create();
        }

        $members = InboxMemberGroup::of([ActorReference::forAgent($agent->parent_agent_id), ActorReference::of($agent)]);

        return Option::fromValue($query->addressedTo($members)->first());
    }

    /**
     * The named inboxes on this id page, oldest first.
     *
     * @return ScopedRecordSelection<Inbox, InboxResolver<Inbox> & RecordResolver<Inbox>, InboxResolver<Option<Inbox>> & OptionResolver<Inbox>, InboxResolver<Collection<int, Inbox>> & CollectionResolver<Inbox>, InboxResolver<LengthAwarePaginator<int, Inbox>> & PaginatorResolver<Inbox>>
     */
    protected static function scopeNamedOnPage(IdListPage $page): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->named()->oldestFirst()->onIdPage($page));
    }

    protected static function missing(string $id): Exception
    {
        return InboxUnavailable::forId($id);
    }
}
