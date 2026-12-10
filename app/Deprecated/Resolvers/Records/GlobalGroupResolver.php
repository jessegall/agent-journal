<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Records;

use App\Deprecated\Records\Models\GlobalGroup;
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
 * The GlobalGroup records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, GlobalGroup>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method GlobalGroupResolver<T> byId(string $id)
 * @method GlobalGroupResolver<T> byIds(list<string> $ids)
 * @method GlobalGroupResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method GlobalGroupResolver<T> ignoringMissing()
 * @method GlobalGroupResolver<T> journal()
 * @method GlobalGroupResolver<T> createdBefore(CarbonImmutable $moment)
 * @method GlobalGroupResolver<T> createdAfter(CarbonImmutable $moment)
 * @method GlobalGroupResolver<T> oldestFirst()
 * @method GlobalGroupResolver<T> newestFirst()
 * @method GlobalGroupResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class GlobalGroupResolver extends ModelResolver
{
    /**
     * @return class-string<GlobalGroup>
     */
    public static function modelClass(): string
    {
        return GlobalGroup::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return GlobalGroupResolver<GlobalGroup>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return GlobalGroupResolver<Option<GlobalGroup>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return GlobalGroupResolver<Collection<int, GlobalGroup>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return GlobalGroupResolver<LengthAwarePaginator<int, GlobalGroup>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
