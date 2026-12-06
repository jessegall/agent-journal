<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Models\Project;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Projects\Generated\ProjectResolverMakers;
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
 * The Project records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProjectResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Project>
 *
 * @method static ScopedRecords<Project, ProjectResolver<Project> & RecordResolver<Project>, ProjectResolver<Option<Project>> & OptionResolver<Project>, ProjectResolver<Collection<int, Project>> & CollectionResolver<Project>, ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project>> listed()
 * @method static ScopedRecords<Project, ProjectResolver<Project> & RecordResolver<Project>, ProjectResolver<Option<Project>> & OptionResolver<Project>, ProjectResolver<Collection<int, Project>> & CollectionResolver<Project>, ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project>> cataloguePage(string|null $afterId, int $limit)
 * @method static ScopedRecords<Project, ProjectResolver<Project> & RecordResolver<Project>, ProjectResolver<Option<Project>> & OptionResolver<Project>, ProjectResolver<Collection<int, Project>> & CollectionResolver<Project>, ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project>> withKey(string $key)
 */
class ProjectResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProjectResolverMakers<T>
     */
    use ProjectResolverMakers;

    /**
     * Every connected project, by label, without those whose folder the owner removed; an installation connects a handful.
     *
     * @return ScopedRecords<Project, ProjectResolver<Project> & RecordResolver<Project>, ProjectResolver<Option<Project>> & OptionResolver<Project>, ProjectResolver<Collection<int, Project>> & CollectionResolver<Project>, ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project>>
     */
    protected static function scopeListed(): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withoutRemovedFolder()->inLabelOrder());
    }

    /**
     * A page of the installation owner's projects in id order, after this id: the catalogue every agent may list, whatever its own project.
     *
     * @return ScopedRecords<Project, ProjectResolver<Project> & RecordResolver<Project>, ProjectResolver<Option<Project>> & OptionResolver<Project>, ProjectResolver<Collection<int, Project>> & CollectionResolver<Project>, ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project>>
     */
    protected static function scopeCataloguePage(string|null $afterId, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inIdOrder()->afterId($afterId)->limit($limit));
    }

    /**
     * The project under the key; none before it is made.
     *
     * @return ScopedRecords<Project, ProjectResolver<Project> & RecordResolver<Project>, ProjectResolver<Option<Project>> & OptionResolver<Project>, ProjectResolver<Collection<int, Project>> & CollectionResolver<Project>, ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project>>
     */
    protected static function scopeWithKey(string $key): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withKey($key));
    }
}
