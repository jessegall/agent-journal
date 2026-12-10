<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Models\PermissionRevocation;
use App\Resolvers\Access\Concerns\PermissionRevocationResolverIdeSupport;
use App\Resolvers\Access\Scopes\PermissionRevocationResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The PermissionRevocation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PermissionRevocation>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static PermissionRevocationResolver<PermissionRevocation> one(string $id)
 * @method static PermissionRevocationResolver<Option<PermissionRevocation>> option(string $id)
 * @method static PermissionRevocationResolver<Collection<int, PermissionRevocation>> collection(string|iterable ...$ids)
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
}
