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

    /**
     * The journal's own project, none before it is made.
     *
     * @return ProjectResolver<Option<Project>>
     */
    public static function localWhenMade(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLocalWhenMade($query));
    }

    /**
     * @param  JournalBuilder<Project>  $query
     * @return Option<Project>
     */
    private static function readLocalWhenMade(JournalBuilder $query): Option
    {
        return Option::fromValue($query->withKey(Project::localKey())->first());
    }

    /**
     * The label of each of these projects, by project id.
     *
     * @param  list<string>  $ids
     * @return ProjectResolver<array<string, string>>
     */
    public static function labelsOf(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLabelsOf($query, $ids));
    }

    /**
     * @param  JournalBuilder<Project>  $query
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    private static function readLabelsOf(JournalBuilder $query, array $ids): array
    {
        return $query->whereKey($ids)->limit(max(count($ids), 1))->pluck('label', 'id')->all();
    }

    /**
     * Whether a project with this key exists.
     *
     * @return ProjectResolver<bool>
     */
    public static function existsWithKey(string $key): self
    {
        return new self(static fn (JournalBuilder $query) => self::readExistsWithKey($query, $key));
    }

    /**
     * @param  JournalBuilder<Project>  $query
     */
    private static function readExistsWithKey(JournalBuilder $query, string $key): bool
    {
        return $query->withKey($key)->exists();
    }
}
