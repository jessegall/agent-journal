<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Inboxes\Models\Inbox;
use App\Messages\Exceptions\InboxUnavailable;
use App\Resolvers\Inboxes\Concerns\InboxResolverIdeSupport;
use App\Resolvers\Inboxes\Scopes\InboxResolverScopes;
use App\Support\Resolver\ModelResolver;
use Exception;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Support\IdListPage;
use Carbon\CarbonImmutable;
use App\Actors\ActorReference;

/**
 * The Inbox records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Inbox>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static InboxResolver<Inbox> one(string $id)
 * @method static InboxResolver<Option<Inbox>> option(string $id)
 * @method static InboxResolver<Collection<int, Inbox>> collection(string|iterable ...$ids)
 * @method InboxResolver<T> byId(string $id)
 * @method InboxResolver<T> byIds(list<string> $ids)
 * @method InboxResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method InboxResolver<T> ignoringMissing()
 * @method InboxResolver<T> active()
 * @method InboxResolver<T> addressedTo(InboxMemberGroup $members)
 * @method InboxResolver<T> withExactly(InboxMemberGroup $members)
 * @method InboxResolver<T> namedOnIdPage(IdListPage $page)
 * @method InboxResolver<T> withMessagesSentBetween(CarbonImmutable $from, CarbonImmutable $until)
 * @method InboxResolver<T> forwardingFor(ActorReference $actor)
 * @method InboxResolver<T> attachedTo(ActorReference $actor)
 * @method InboxResolver<T> withName(string $name)
 * @method InboxResolver<T> labelHolding(string $words)
 * @method InboxResolver<T> oldestFirst()
 * @method InboxResolver<T> newestFirst()
 * @method InboxResolver<T> createdBefore(CarbonImmutable $moment)
 * @method InboxResolver<T> createdAfter(CarbonImmutable $moment)
 * @method InboxResolver<T> updatedSince(CarbonImmutable $moment)
 * @method InboxResolver<T> forUser(string $userId)
 * @method InboxResolver<T> forAgent(string $agentId)
 */
class InboxResolver extends ModelResolver
{
    /**
     * @return class-string<Inbox>
     */
    public static function modelClass(): string
    {
        return Inbox::class;
    }
    protected static function missing(string $id): Exception
    {
        return InboxUnavailable::forId($id);
    }
}
