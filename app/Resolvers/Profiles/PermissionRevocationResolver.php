<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\PermissionRevocation;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\Generated\PermissionRevocationResolverMakers;
use App\Shell\Dtos\ShellPermissions;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PermissionRevocation records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PermissionRevocationResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<PermissionRevocation>
 *
 * @method static PermissionRevocationResolver<PermissionRevocation> & RecordResolver<PermissionRevocation> oneById(string $id)
 * @method static PermissionRevocationResolver<Option<PermissionRevocation>> & OptionResolver<PermissionRevocation> optionalById(string $id)
 * @method static PermissionRevocationResolver<Collection<int, PermissionRevocation>> & CollectionResolver<PermissionRevocation> manyById(string ...$ids)
 * @method static PermissionRevocationResolver<LengthAwarePaginator<int, PermissionRevocation>> & PaginatorResolver<PermissionRevocation> pageById(RecordPage $page, string ...$ids)
 * @method static PermissionRevocationResolver<ShellPermissions> afterRevocations(ShellPermissions $permissions)
 */
class PermissionRevocationResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopeAfterRevocations(ShellPermissions $permissions): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAfterRevocations($query, $permissions));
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
