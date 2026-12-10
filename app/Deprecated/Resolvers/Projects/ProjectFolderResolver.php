<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Projects;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\Models\ProjectFolder;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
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
 * Written by php tools/refactor resolver-methods:
 *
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
 *
 * @deprecated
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
     * The record of the id; a missing one is refused by name.
     *
     * @return ProjectFolderResolver<ProjectFolder>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ProjectFolderResolver<Option<ProjectFolder>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProjectFolderResolver<Collection<int, ProjectFolder>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProjectFolderResolver<LengthAwarePaginator<int, ProjectFolder>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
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
