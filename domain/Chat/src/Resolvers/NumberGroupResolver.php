<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Records\Models\NumberGroup;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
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
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return NumberGroupResolver<Collection<int, NumberGroup>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
