<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Models\Support\JournalBuilder;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Projects\Concerns\ProjectFolderResolverIdeSupport;
use App\Resolvers\Projects\Scopes\ProjectFolderResolverScopes;
use App\Support\IdList;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Projects\Dtos\ProjectOwner;
use Carbon\CarbonImmutable;

/**
 * The ProjectFolder records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProjectFolder>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ProjectFolderResolver<ProjectFolder> one(string $id)
 * @method static ProjectFolderResolver<Option<ProjectFolder>> option(string $id)
 * @method static ProjectFolderResolver<Collection<int, ProjectFolder>> collection(string|iterable ...$ids)
 * @method ProjectFolderResolver<T> byId(string $id)
 * @method ProjectFolderResolver<T> byIds(list<string> $ids)
 * @method ProjectFolderResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ProjectFolderResolver<T> ignoringMissing()
 * @method ProjectFolderResolver<T> inProject(ProjectOwner $owner)
 * @method ProjectFolderResolver<T> forProject(string $projectId)
 * @method ProjectFolderResolver<T> ofExport(string $export)
 * @method ProjectFolderResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ProjectFolderResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ProjectFolderResolver<T> oldestFirst()
 * @method ProjectFolderResolver<T> newestFirst()
 * @method ProjectFolderResolver<T> updatedSince(CarbonImmutable $moment)
 * @method ProjectFolderResolver<T> ofProject(string $projectId)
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
