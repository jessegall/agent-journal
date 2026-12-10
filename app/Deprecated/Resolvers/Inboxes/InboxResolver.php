<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Inboxes;

use App\Deprecated\Actors\ActorReference;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Messages\Exceptions\InboxUnavailable;
use App\Deprecated\Support\IdListPage;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Inbox records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Inbox>
 *
 * Written by php tools/refactor resolver-methods:
 *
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
 *
 * @deprecated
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

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return InboxResolver<Inbox>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return InboxResolver<Option<Inbox>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return InboxResolver<Collection<int, Inbox>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return InboxResolver<LengthAwarePaginator<int, Inbox>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * The refusal of an id no Inbox has.
     */
    protected static function missing(string $id): Exception
    {
        return InboxUnavailable::forId($id);
    }
}
