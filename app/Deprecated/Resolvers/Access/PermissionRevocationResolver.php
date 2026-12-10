<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Access;

use App\Deprecated\Access\Models\PermissionRevocation;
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
 * The PermissionRevocation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PermissionRevocation>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method PermissionRevocationResolver<T> byId(string $id)
 * @method PermissionRevocationResolver<T> byIds(list<string> $ids)
 * @method PermissionRevocationResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method PermissionRevocationResolver<T> ignoringMissing()
 * @method PermissionRevocationResolver<T> ofSource(string $source)
 * @method PermissionRevocationResolver<T> oldestFirst()
 * @method PermissionRevocationResolver<T> newestFirst()
 * @method PermissionRevocationResolver<T> createdBefore(CarbonImmutable $moment)
 * @method PermissionRevocationResolver<T> createdAfter(CarbonImmutable $moment)
 * @method PermissionRevocationResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class PermissionRevocationResolver extends ModelResolver
{
    /**
     * @return class-string<PermissionRevocation>
     */
    public static function modelClass(): string
    {
        return PermissionRevocation::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return PermissionRevocationResolver<PermissionRevocation>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return PermissionRevocationResolver<Option<PermissionRevocation>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return PermissionRevocationResolver<Collection<int, PermissionRevocation>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return PermissionRevocationResolver<LengthAwarePaginator<int, PermissionRevocation>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
