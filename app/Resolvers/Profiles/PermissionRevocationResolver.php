<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\PermissionRevocation;
use App\Shell\Dtos\ShellPermission;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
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
 * @method PermissionRevocationResolver<PermissionRevocation> one(string $id)
 * @method PermissionRevocationResolver<Option<PermissionRevocation>> option(string $id)
 * @method PermissionRevocationResolver collection(string ...$ids)
 * @method PermissionRevocationResolver paginator(RecordPage $page, string ...$ids)
 * @method PermissionRevocationResolver<ShellPermission> afterRevocations(ShellPermission $permissions)
 *
 * @phpstan-method PermissionRevocationResolver<Collection<int, PermissionRevocation>> collection(string ...$ids)
 * @phpstan-method PermissionRevocationResolver<LengthAwarePaginator<int, PermissionRevocation>> paginator(RecordPage $page, string ...$ids)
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
