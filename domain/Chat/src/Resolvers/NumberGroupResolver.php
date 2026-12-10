<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Deprecated\Records\Models\NumberGroup;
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
 * The NumberGroup records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NumberGroup>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method NumberGroupResolver<T> byId(string $id)
 * @method NumberGroupResolver<T> byIds(list<string> $ids)
 * @method NumberGroupResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method NumberGroupResolver<T> ignoringMissing()
 * @method NumberGroupResolver<T> named(string $name)
 * @method NumberGroupResolver<T> createdBefore(CarbonImmutable $moment)
 * @method NumberGroupResolver<T> createdAfter(CarbonImmutable $moment)
 * @method NumberGroupResolver<T> oldestFirst()
 * @method NumberGroupResolver<T> newestFirst()
 * @method NumberGroupResolver<T> updatedSince(CarbonImmutable $moment)
 * @method NumberGroupResolver<T> forShare(string $shareId)
 * @method NumberGroupResolver<T> forSkill(string $skillId)
 *
 * @deprecated
 */
class NumberGroupResolver extends ModelResolver
{
    /**
     * @return class-string<NumberGroup>
     */
    public static function modelClass(): string
    {
        return NumberGroup::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return NumberGroupResolver<NumberGroup>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return NumberGroupResolver<Option<NumberGroup>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return NumberGroupResolver<Collection<int, NumberGroup>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return NumberGroupResolver<LengthAwarePaginator<int, NumberGroup>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
