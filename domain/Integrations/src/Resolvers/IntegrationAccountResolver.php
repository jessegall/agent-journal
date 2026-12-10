<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The IntegrationAccount records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, IntegrationAccount>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method IntegrationAccountResolver<T> byId(string $id)
 * @method IntegrationAccountResolver<T> byIds(list<string> $ids)
 * @method IntegrationAccountResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method IntegrationAccountResolver<T> ignoringMissing()
 * @method IntegrationAccountResolver<T> of(IntegrationProvider $provider)
 * @method IntegrationAccountResolver<T> acrossActors()
 * @method IntegrationAccountResolver<T> ownedBy(ActorReference $actor)
 * @method IntegrationAccountResolver<T> byActor(ActorReference $actor)
 * @method IntegrationAccountResolver<T> acrossOwners()
 * @method IntegrationAccountResolver<T> createdBefore(CarbonImmutable $moment)
 * @method IntegrationAccountResolver<T> createdAfter(CarbonImmutable $moment)
 * @method IntegrationAccountResolver<T> oldestFirst()
 * @method IntegrationAccountResolver<T> newestFirst()
 * @method IntegrationAccountResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class IntegrationAccountResolver extends ModelResolver
{
    /**
     * @return class-string<IntegrationAccount>
     */
    public static function modelClass(): string
    {
        return IntegrationAccount::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return IntegrationAccountResolver<IntegrationAccount>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return IntegrationAccountResolver<Option<IntegrationAccount>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return IntegrationAccountResolver<Collection<int, IntegrationAccount>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return IntegrationAccountResolver<LengthAwarePaginator<int, IntegrationAccount>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
