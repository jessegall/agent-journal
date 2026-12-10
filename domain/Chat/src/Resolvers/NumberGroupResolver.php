<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Records\Models\NumberGroup;
use App\Support\Resolver\ModelResolver;
use Domain\Chat\Resolvers\Concerns\NumberGroupResolverIdeSupport;
use Domain\Chat\Resolvers\Scopes\NumberGroupResolverScopes;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The NumberGroup records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NumberGroup>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static NumberGroupResolver<NumberGroup> one(string $id)
 * @method static NumberGroupResolver<Option<NumberGroup>> option(string $id)
 * @method static NumberGroupResolver<Collection<int, NumberGroup>> collection(string|iterable ...$ids)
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
}
