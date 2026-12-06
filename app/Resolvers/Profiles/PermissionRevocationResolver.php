<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\PermissionRevocation;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Profiles\Generated\PermissionRevocationResolverMakers;
use App\Shell\Dtos\ShellPermissions;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;

/**
 * The PermissionRevocation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PermissionRevocationResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<PermissionRevocation>
 */
class PermissionRevocationResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use PermissionRevocationResolverMakers<T>
     */
    use PermissionRevocationResolverMakers;

    /**
     * The permissions narrowed by every revocation of their source.
     *
     * @return PermissionRevocationResolver<ShellPermissions>
     */
    public static function afterRevocations(ShellPermissions $permissions): self
    {
        return new self(static fn (JournalBuilder $query) => self::readAfterRevocations($query, $permissions));
    }

    /**
     * @param  JournalBuilder<PermissionRevocation>  $query
     */
    private static function readAfterRevocations(JournalBuilder $query, ShellPermissions $permissions): ShellPermissions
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
