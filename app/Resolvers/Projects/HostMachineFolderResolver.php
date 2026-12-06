<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Models\HostMachineFolder;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Projects\Generated\HostMachineFolderResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The HostMachineFolder records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in HostMachineFolderResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<HostMachineFolder>
 *
 * @method static HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder> oneById(string $id)
 * @method static HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder> optionalById(string $id)
 * @method static HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder> manyById(string ...$ids)
 * @method static HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<HostMachineFolder, HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder>, HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder>, HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder>, HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder>> linked()
 * @method static ScopedRecordSelection<HostMachineFolder, HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder>, HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder>, HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder>, HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder>> linkedWithId(string $id)
 * @method static ScopedRecordSelection<HostMachineFolder, HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder>, HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder>, HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder>, HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder>> linkedForProject(string $projectId)
 * @method static ScopedRecordSelection<HostMachineFolder, HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder>, HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder>, HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder>, HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder>> linkedByKeyDigest(string $digest)
 */
class HostMachineFolderResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use HostMachineFolderResolverMakers<T>
     */
    use HostMachineFolderResolverMakers;

    /**
     * The folders linked from other machines that are not removed, newest first.
     *
     * @return ScopedRecordSelection<HostMachineFolder, HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder>, HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder>, HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder>, HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder>>
     */
    protected static function scopeLinked(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->linked()->newestFirst()->limit(100));
    }

    /**
     * The linked folder with the id; none for a removed one.
     *
     * @return ScopedRecordSelection<HostMachineFolder, HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder>, HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder>, HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder>, HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder>>
     */
    protected static function scopeLinkedWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->linked()->whereKey($id));
    }

    /**
     * The project's linked folder on another machine, locked for its removal; none for a project with no such folder.
     *
     * @return ScopedRecordSelection<HostMachineFolder, HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder>, HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder>, HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder>, HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder>>
     */
    protected static function scopeLinkedForProject(string $projectId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->linked()->ofProject($projectId));
    }

    /**
     * The linked folder whose folder key has the digest; none for an unknown key or a removed folder.
     *
     * @return ScopedRecordSelection<HostMachineFolder, HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder>, HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder>, HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder>, HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder>>
     */
    protected static function scopeLinkedByKeyDigest(string $digest): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->linked()->withKeyDigest($digest));
    }
}
