<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Projects\Generated\ProjectFolderResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\ProjectSubject;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<ProjectFolder>
 *
 * @method static ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder> oneById(string $id)
 * @method static ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder> optionalById(string $id)
 * @method static ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder> manyById(string ...$ids)
 * @method static ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>> forProject(string $projectId)
 * @method static ScopedRecordSelection<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>> forExport(string $export)
 * @method static ScopedRecordSelection<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>> readyForProject(string $projectId)
 * @method static ProjectFolderResolver<array<string, ProjectFolder>> forExports(list<string> $exports)
 * @method static ProjectFolderResolver<bool> hasWorktreesIn(string $projectId)
 * @method static ProjectFolderResolver<array<string, ProjectFolder>> readyForProjects(list<string> $ids)
 */
class ProjectFolderResolver extends ModelResolver implements ProjectSubject, SubjectResolver
{
    /**
     * @use ProjectFolderResolverMakers<T>
     */
    use ProjectFolderResolverMakers;

    /**
     * Keeps the folders of the owner's project; a folder always belongs to one project, so Global keeps none.
     *
     * @param  JournalBuilder<*>  $query
     */
    public static function restrictToProject(JournalBuilder $query, ProjectOwner $owner): void
    {
        if ($owner->isGlobal()) {
            $query->whereKey([]);

            return;
        }

        /**
         * @var JournalBuilder<ProjectFolder> $folders the query of this subject's own model
         */
        $folders = $query;
        $folders->ofProject($owner->projectId());
    }

    /**
     * The project's folder, locked for the change; a project made otherwise has none, and asking for it fails.
     *
     * @return ScopedRecordSelection<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    protected static function scopeForProject(string $projectId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProject($projectId));
    }

    /**
     * The folder of the export, whichever project holds it.
     *
     * @return ScopedRecordSelection<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    protected static function scopeForExport(string $export): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofExport($export));
    }

    /**
     * The project's folder an agent may read now: verified and ready; none while it prepares, failed or was removed.
     *
     * @return ScopedRecordSelection<ProjectFolder, ProjectFolderResolver<ProjectFolder> & RecordResolver<ProjectFolder>, ProjectFolderResolver<Option<ProjectFolder>> & OptionResolver<ProjectFolder>, ProjectFolderResolver<Collection<int, ProjectFolder>> & CollectionResolver<ProjectFolder>, ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> & PaginatorResolver<ProjectFolder>>
     */
    protected static function scopeReadyForProject(string $projectId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProject($projectId)->ready());
    }

    /**
     * The folders of these exports, by export id; an export no project holds is left out.
     *
     * @param  list<string>  $exports
     * @return ProjectFolderResolver<array<string, ProjectFolder>>
     */
    protected static function scopeForExports(array $exports): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readForExports($query, $exports));
    }

    /**
     * @param  JournalBuilder<ProjectFolder>  $query
     * @param  list<string>  $exports
     * @return array<string, ProjectFolder>
     */
    private static function readForExports(JournalBuilder $query, array $exports): array
    {
        return $query->ofExports($exports)->with('project')->limit(count($exports))->get()->keyBy('export_id')->all();
    }

    /**
     * Whether the project's ready folder lets agents work in linked worktrees of their own.
     *
     * @return ProjectFolderResolver<bool>
     */
    protected static function scopeHasWorktreesIn(string $projectId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasWorktreesIn($query, $projectId));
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
    protected static function scopeReadyForProjects(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readReadyForProjects($query, $ids));
    }

    /**
     * @param  JournalBuilder<ProjectFolder>  $query
     * @param  list<string>  $ids
     * @return array<string, ProjectFolder>
     */
    private static function readReadyForProjects(JournalBuilder $query, array $ids): array
    {
        return $query->ofProjects($ids)->ready()->limit(count($ids))->get()->keyBy('project_id')->all();
    }
}
