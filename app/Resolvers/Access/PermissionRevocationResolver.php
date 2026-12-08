<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Models\PermissionRevocation;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Access\Concerns\PermissionRevocationResolverIdeSupport;
use App\Resolvers\Access\Scopes\PermissionRevocationResolverScopes;
use App\Shell\Dtos\ShellPermission;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;

/**
 * The PermissionRevocation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PermissionRevocation>
 */
class PermissionRevocationResolver extends ModelResolver
{
    use PermissionRevocationResolverIdeSupport;
    use PermissionRevocationResolverScopes;

    /**
     * The permissions narrowed by every revocation of their source.
     *
     * @return PermissionRevocationResolver<ShellPermission>
     */
    public static function afterRevocations(ShellPermission $permissions): self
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
