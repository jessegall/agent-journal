<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Models\ProjectFolder;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Projects\Generated\ProjectFolderResolverMakers;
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
 * The ProjectFolder records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProjectFolderResolverMakers, which make:resolver rewrites.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProjectFolder>
 */
class ProjectFolderResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProjectFolderResolverMakers<T>
     */
    use ProjectFolderResolverMakers;

    /**
     * The folder with this id, locked until the transaction ends.
     *
     * @return ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    public static function all(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id));
    }

    /**
     * The project's folder, locked for the change; a project made otherwise has none, and asking for it fails.
     *
     * @return ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    public static function ofProject(string $projectId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProject($projectId));
    }

    /**
     * The folder of the export, whichever project holds it.
     *
     * @return ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    public static function ofExport(string $export): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofExport($export));
    }

    /**
     * The project's folder, locked while an agent is given it, whatever its state; none for a project without one.
     *
     * @return ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    public static function destination(string $projectId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProject($projectId));
    }

    /**
     * The folder reserved for exactly this project and export, if they were reserved together.
     *
     * @return ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    public static function ofPair(string $projectId, string $export): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProject($projectId)->ofExport($export));
    }

    /**
     * The folder under its id when it is verified and ready.
     *
     * @return ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    public static function ready(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id)->ready());
    }

    /**
     * The project's folder an agent may read now: verified and ready; none while it prepares, failed or was removed.
     *
     * @return ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    public static function readyOfProject(string $projectId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProject($projectId)->ready());
    }
}
