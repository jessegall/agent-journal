<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Assignments\Exceptions\AssigneeUnavailable;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Messages\Exceptions\InboxUnavailable;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Inboxes\Scopes\InboxResolverScopes;
use App\Support\Assign\AssigneeIdentity;
use App\Support\IdListPage;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Exception;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;

/**
 * The Inbox records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Inbox>
 */
class InboxResolver extends ModelResolver
{
    use InboxResolverScopes;

    /**
     * @return class-string<Inbox>
     */
    public static function modelClass(): string
    {
        return Inbox::class;
    }

    /**
     * The Inbox of the id; a missing one is refused by name.
     *
     * @return InboxResolver<Inbox>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Inbox of the id, or none.
     *
     * @return InboxResolver<Option<Inbox>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Inbox of the ids, in key order; a missing one is refused by name.
     *
     * @return InboxResolver<Collection<int, Inbox>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The Inbox records named named.
     *
     * @return ScopedRecordSelection<Inbox>
     */
    public static function named(string $name): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withName($name));
    }

    /**
     * The named inbox an assignment goes to, locked until the transaction ends; one that is gone refuses the assignee.
     *
     * @return ScopedRecordSelection<Inbox>
     */
    public static function namedForAssignee(AssigneeIdentity $assignee): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->named()->whereKey($assignee->id))
            ->refusing(AssigneeUnavailable::forActor($assignee));
    }

    /**
     * The inbox the member set's address names; none while no inbox holds it.
     *
     * @return ScopedRecordSelection<Inbox>
     */
    public static function addressedTo(InboxMemberGroup $members): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->addressedTo($members));
    }

    /**
     * The actor's oldest forwarding inbox.
     *
     * @return ScopedRecordSelection<Inbox>
     */
    public static function oldestForwardingFor(ActorReference $actor): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forwarding()->attachedTo($actor)->oldestFirst());
    }

    /**
     * The inbox when it is not being removed.
     *
     * @return ScopedRecordSelection<Inbox>
     */
    public static function notRemovingWithId(string $inboxId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->active()->whereKey($inboxId));
    }

    /**
     * The inbox that holds the message.
     *
     * @return ScopedRecordSelection<Inbox>
     */
    public static function holdingMessage(string $messageId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->holdingMessage($messageId));
    }

    /**
     * The inboxes that hold these messages, with those messages and their reads.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Inbox>
     */
    public static function holdingMessagesWithReads(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->holdingMessagesWithReads($ids));
    }

    /**
     * The inboxes with messages sent in the window, with those messages.
     *
     * @return ScopedRecordSelection<Inbox>
     */
    public static function withMessagesSentBetween(CarbonImmutable $from, CarbonImmutable $until): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withMessagesSentBetween($from, $until));
    }

    /**
     * The named inboxes among these, oldest first.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Inbox>
     */
    public static function namedAmong(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->named()->whereKey($ids)->oldestFirst());
    }

    /**
     * The inbox a subagent shares with the agent that dispatched it, opened with the brief; none for an agent no other
     * agent dispatched.
     *
     * @return InboxResolver<Option<Inbox>>
     */
    public static function sharedWithParentFor(Agent $agent): self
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

        $members = InboxMemberGroup::of([
            ActorReference::forAgent($agent->parent_agent_id),
            ActorReference::of($agent),
        ]);

        return Option::fromValue($query->addressedTo($members)->first());
    }

    /**
     * The inboxes the actor is an active member of, with their active members.
     *
     * @return ScopedRecordSelection<Inbox>
     */
    public static function attachedTo(ActorReference $actor): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->attachedTo($actor)->with('activeMembers'));
    }

    /**
     * The ids, among these, of the inboxes the actor is an active member of.
     *
     * @param  list<string>  $ids
     * @return InboxResolver<list<string>>
     */
    public static function attachedIdsAmong(ActorReference $actor, array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAttachedIdsAmong($query, $actor, $ids));
    }

    /**
     * @param  JournalBuilder<Inbox>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readAttachedIdsAmong(JournalBuilder $query, ActorReference $actor, array $ids): array
    {
        return array_values($query->attachedTo($actor)->whereKey($ids)->pluck('id')->all());
    }

    /**
     * The named inboxes on this id page, oldest first.
     *
     * @return ScopedRecordSelection<Inbox>
     */
    public static function namedOnPage(IdListPage $page): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->named()->oldestFirst()->onIdPage($page));
    }

    protected static function missing(string $id): Exception
    {
        return InboxUnavailable::forId($id);
    }
}
