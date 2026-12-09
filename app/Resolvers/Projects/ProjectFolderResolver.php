<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Models\Support\JournalBuilder;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Projects\Concerns\ProjectFolderResolverIdeSupport;
use App\Resolvers\Projects\Scopes\ProjectFolderResolverScopes;
use App\Support\IdList;
use App\Support\Resolver\ModelResolver;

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
    use ProjectFolderResolverIdeSupport;
    use ProjectFolderResolverScopes;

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
     * @param  string|list<string>  ...$ids
     * @return ProjectFolderResolver<array<string, ProjectFolder>>
     */
    public static function readyForProjects(array|string ...$ids): self
    {
        $flatIds = IdList::flatten($ids);

        return self::reading(static fn (JournalBuilder $query) => self::readReadyForProjects($query, $flatIds));
    }

    /**
     * @param  JournalBuilder<ProjectFolder>  $query
     * @param  string|list<string>  ...$ids
     * @return array<string, ProjectFolder>
     */
    private static function readReadyForProjects(JournalBuilder $query, array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        return $query->forProjects($flatIds)->ready()->limit(count($flatIds))->get()->keyBy('project_id')->all();
    }
}
