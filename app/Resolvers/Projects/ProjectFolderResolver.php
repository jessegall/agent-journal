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
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProjectFolder>
 *
 * @method static ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>> all(string $id)
 * @method static ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>> ofProject(string $projectId)
 * @method static ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>> ofExport(string $export)
 * @method static ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>> destination(string $projectId)
 * @method static ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>> ofPair(string $projectId, string $export)
 * @method static ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>> ready(string $id)
 * @method static ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>> readyOfProject(string $projectId)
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
    protected static function scopeAll(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id));
    }

    /**
     * The project's folder, locked for the change; a project made otherwise has none, and asking for it fails.
     *
     * @return ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    protected static function scopeOfProject(string $projectId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProject($projectId));
    }

    /**
     * The folder of the export, whichever project holds it.
     *
     * @return ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    protected static function scopeOfExport(string $export): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofExport($export));
    }

    /**
     * The project's folder, locked while an agent is given it, whatever its state; none for a project without one.
     *
     * @return ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    protected static function scopeDestination(string $projectId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProject($projectId));
    }

    /**
     * The folder reserved for exactly this project and export, if they were reserved together.
     *
     * @return ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    protected static function scopeOfPair(string $projectId, string $export): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProject($projectId)->ofExport($export));
    }

    /**
     * The folder under its id when it is verified and ready.
     *
     * @return ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    protected static function scopeReady(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id)->ready());
    }

    /**
     * The project's folder an agent may read now: verified and ready; none while it prepares, failed or was removed.
     *
     * @return ScopedRecords<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    protected static function scopeReadyOfProject(string $projectId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProject($projectId)->ready());
    }

    /**
     * The folders of these exports, by export id; an export no project holds is left out.
     *
     * @param  list<string>  $exports
     * @return ProjectFolderResolver<array<string, ProjectFolder>>
     */
    public static function ofExports(array $exports): self
    {
        return new self(static fn (JournalBuilder $query) => self::readOfExports($query, $exports));
    }

    /**
     * @param  JournalBuilder<ProjectFolder>  $query
     * @param  list<string>  $exports
     * @return array<string, ProjectFolder>
     */
    private static function readOfExports(JournalBuilder $query, array $exports): array
    {
        return $query->ofExports($exports)->with('project')->limit(count($exports))->get()->keyBy('export_id')->all();
    }

    /**
     * Whether the project's ready folder lets agents work in linked worktrees of their own.
     *
     * @return ProjectFolderResolver<bool>
     */
    public static function hasWorktreesIn(string $projectId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasWorktreesIn($query, $projectId));
    }

    /**
     * @param  JournalBuilder<ProjectFolder>  $query
     */
    private static function readHasWorktreesIn(JournalBuilder $query, string $projectId): bool
    {
        return $query->ofProject($projectId)->ready()->allowingWorktrees()->exists();
    }

    /**
     * The ready folders of these projects, by project id; a project with none ready is missing from the answer.
     *
     * @param  list<string>  $ids
     * @return ProjectFolderResolver<array<string, ProjectFolder>>
     */
    public static function readyOfProjects(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readReadyOfProjects($query, $ids));
    }

    /**
     * @param  JournalBuilder<ProjectFolder>  $query
     * @param  list<string>  $ids
     * @return array<string, ProjectFolder>
     */
    private static function readReadyOfProjects(JournalBuilder $query, array $ids): array
    {
        return $query->ofProjects($ids)->ready()->limit(count($ids))->get()->keyBy('project_id')->all();
    }
}
