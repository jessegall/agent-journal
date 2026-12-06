<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Models\HostMachineFolder;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Projects\Generated\HostMachineFolderResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The HostMachineFolder records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in HostMachineFolderResolverMakers, which make:resolver rewrites.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<HostMachineFolder>
 */
class HostMachineFolderResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use HostMachineFolderResolverMakers<T>
     */
    use HostMachineFolderResolverMakers;

    /**
     * The folders linked from other machines that are not removed, newest first.
     *
     * @return ScopedRecords<HostMachineFolder, HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder>, HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder>, HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder>, HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder>>
     */
    public static function linked(): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->linked()->newestFirst()->limit(100));
    }

    /**
     * The linked folder with the id; none for a removed one.
     *
     * @return ScopedRecords<HostMachineFolder, HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder>, HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder>, HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder>, HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder>>
     */
    public static function linkedWithId(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->linked()->whereKey($id));
    }

    /**
     * The project's linked folder on another machine, locked for its removal; none for a project with no such folder.
     *
     * @return ScopedRecords<HostMachineFolder, HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder>, HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder>, HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder>, HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder>>
     */
    public static function linkedOfProject(string $projectId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->linked()->ofProject($projectId));
    }

    /**
     * The linked folder whose folder key has the digest; none for an unknown key or a removed folder.
     *
     * @return ScopedRecords<HostMachineFolder, HostMachineFolderResolver<HostMachineFolder> & RecordResolver<HostMachineFolder>, HostMachineFolderResolver<Option<HostMachineFolder>> & OptionResolver<HostMachineFolder>, HostMachineFolderResolver<Collection<int, HostMachineFolder>> & CollectionResolver<HostMachineFolder>, HostMachineFolderResolver<LengthAwarePaginator<int, HostMachineFolder>> & PaginatorResolver<HostMachineFolder>>
     */
    public static function linkedByKeyDigest(string $digest): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->linked()->withKeyDigest($digest));
    }
}
