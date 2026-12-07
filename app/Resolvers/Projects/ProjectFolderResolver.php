<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Models\ProjectFolder;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProjectFolder records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProjectFolder>
 *
 * @method ProjectFolderResolver<ProjectFolder> one(string $id)
 * @method ProjectFolderResolver<Option<ProjectFolder>> option(string $id)
 * @method ProjectFolderResolver collection(string ...$ids)
 * @method ProjectFolderResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forProject(string $projectId)
 * @method ScopedRecordSelection forExport(string $export)
 * @method ScopedRecordSelection readyForProject(string $projectId)
 * @method ProjectFolderResolver forExports(list $exports)
 * @method ProjectFolderResolver readyForProjects(list $ids)
 *
 * @phpstan-method ProjectFolderResolver<Collection<int, ProjectFolder>> collection(string ...$ids)
 * @phpstan-method ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>> paginator(RecordPage $page, string ...$ids)
 * @phpstan-method ProjectFolderResolver<array<string, ProjectFolder>> forExports(list $exports)
 * @phpstan-method ProjectFolderResolver<array<string, ProjectFolder>> readyForProjects(list $ids)
 */
class ProjectFolderResolver extends ModelResolver
{
    /**
     * @return class-string<ProjectFolder>
     */
    public static function modelClass(): string
    {
        return ProjectFolder::class;
    }

    /**
     * The project's folder, locked for the change; a project made otherwise has none, and asking for it fails.
     *
     * @return ScopedRecordSelection<ProjectFolder>
     */
    protected static function scopeForProject(string $projectId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forProject($projectId));
    }

    /**
     * The folder of the export, whichever project holds it.
     *
     * @return ScopedRecordSelection<ProjectFolder>
     */
    protected static function scopeForExport(string $export): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofExport($export));
    }

    /**
     * The project's folder an agent may read now: verified and ready; none while it prepares, failed or was removed.
     *
     * @return ScopedRecordSelection<ProjectFolder>
     */
    protected static function scopeReadyForProject(string $projectId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forProject($projectId)->ready());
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
        return $query->forProjects($ids)->ready()->limit(count($ids))->get()->keyBy('project_id')->all();
    }
}
