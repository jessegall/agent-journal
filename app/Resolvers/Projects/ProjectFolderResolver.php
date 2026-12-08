<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Models\Support\JournalBuilder;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Projects\Scopes\ProjectFolderResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProjectFolder records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProjectFolder>
 */
class ProjectFolderResolver extends ModelResolver
{
    use ProjectFolderResolverScopes;

    /**
     * @return class-string<ProjectFolder>
     */
    public static function modelClass(): string
    {
        return ProjectFolder::class;
    }

    /**
     * The ProjectFolder of the id; a missing one is refused by name.
     *
     * @return ProjectFolderResolver<ProjectFolder>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProjectFolder of the id, or none.
     *
     * @return ProjectFolderResolver<Option<ProjectFolder>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProjectFolder of the ids, in key order; a missing one is refused by name.
     *
     * @return ProjectFolderResolver<Collection<int, ProjectFolder>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The project's folder, locked for the change; a project made otherwise has none, and asking for it fails.
     *
     * @return ScopedRecordSelection<ProjectFolder>
     */
    public static function forProject(string $projectId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forProject($projectId));
    }

    /**
     * The folder of the export, whichever project holds it.
     *
     * @return ScopedRecordSelection<ProjectFolder>
     */
    public static function forExport(string $export): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofExport($export));
    }

    /**
     * The project's folder an agent may read now: verified and ready; none while it prepares, failed or was removed.
     *
     * @return ScopedRecordSelection<ProjectFolder>
     */
    public static function readyForProject(string $projectId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forProject($projectId)->ready());
    }

    /**
     * The folders of these exports, by export id; an export no project holds is left out.
     *
     * @param  list<string>  $exports
     * @return ProjectFolderResolver<array<string, ProjectFolder>>
     */
    public static function forExports(array $exports): self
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
    public static function readyForProjects(array $ids): self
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
