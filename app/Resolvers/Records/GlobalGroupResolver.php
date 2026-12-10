<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\GlobalGroup;
use App\Resolvers\Records\Concerns\GlobalGroupResolverIdeSupport;
use App\Resolvers\Records\Scopes\GlobalGroupResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The GlobalGroup records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, GlobalGroup>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static GlobalGroupResolver<GlobalGroup> one(string $id)
 * @method static GlobalGroupResolver<Option<GlobalGroup>> option(string $id)
 * @method static GlobalGroupResolver<Collection<int, GlobalGroup>> collection(string|iterable ...$ids)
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
}
