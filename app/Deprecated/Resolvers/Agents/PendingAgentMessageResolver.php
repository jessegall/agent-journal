<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Agents;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Models\PendingAgentMessage;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PendingAgentMessage records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PendingAgentMessage>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method PendingAgentMessageResolver<T> byId(string $id)
 * @method PendingAgentMessageResolver<T> byIds(list<string> $ids)
 * @method PendingAgentMessageResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method PendingAgentMessageResolver<T> ignoringMissing()
 * @method PendingAgentMessageResolver<T> acrossActors()
 * @method PendingAgentMessageResolver<T> ownedBy(ActorReference $actor)
 * @method PendingAgentMessageResolver<T> byActor(ActorReference $actor)
 * @method PendingAgentMessageResolver<T> acrossOwners()
 * @method PendingAgentMessageResolver<T> createdBefore(CarbonImmutable $moment)
 * @method PendingAgentMessageResolver<T> createdAfter(CarbonImmutable $moment)
 * @method PendingAgentMessageResolver<T> oldestFirst()
 * @method PendingAgentMessageResolver<T> newestFirst()
 * @method PendingAgentMessageResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class PendingAgentMessageResolver extends ModelResolver
{
    /**
     * @return class-string<PendingAgentMessage>
     */
    public static function modelClass(): string
    {
        return PendingAgentMessage::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return PendingAgentMessageResolver<PendingAgentMessage>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return PendingAgentMessageResolver<Option<PendingAgentMessage>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return PendingAgentMessageResolver<Collection<int, PendingAgentMessage>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return PendingAgentMessageResolver<LengthAwarePaginator<int, PendingAgentMessage>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
