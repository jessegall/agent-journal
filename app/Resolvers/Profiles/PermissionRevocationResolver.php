<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\PermissionRevocation;
use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Profiles\Generated\PermissionRevocationResolverMakers;
use App\Shell\Dtos\ShellPermission;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Support\Collection;

/**
 * The PermissionRevocation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PermissionRevocationResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<PermissionRevocation>
 *
 * @method PermissionRevocationResolver oneById(string $id)
 * @method PermissionRevocationResolver optionalById(string $id)
 * @method PermissionRevocationResolver manyById(string ...$ids)
 * @method PermissionRevocationResolver pageById(RecordPage $page, string ...$ids)
 * @method PermissionRevocationResolver afterRevocations(ShellPermission $permissions)
 */
class PermissionRevocationResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use PermissionRevocationResolverMakers<T>
     */
    use PermissionRevocationResolverMakers;

    /**
     * The permissions narrowed by every revocation of their source.
     *
     * @return PermissionRevocationResolver<ShellPermission>
     */
    protected static function scopeAfterRevocations(ShellPermission $permissions): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAfterRevocations($query, $permissions));
    }

    /**
     * @param  JournalBuilder<PermissionRevocation>  $query
     */
    private static function readAfterRevocations(JournalBuilder $query, ShellPermission $permissions): ShellPermission
    {
        $revocations = [];

        // The revocations come a chunk at a time; each narrows the permissions in the order they were made.
        $query->ofSource($permissions->source)->chunkById(200, function (Collection $chunk) use (&$revocations): void {
            array_push($revocations, ...$chunk->all());
        });

        $narrowed = $permissions;

        foreach ($revocations as $revocation) {
            $narrowed = $revocation->narrowing($narrowed);
        }

        return $narrowed;
    }
}
