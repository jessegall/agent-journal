<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Models\Project;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Projects\Generated\ProjectResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<Project>
 *
 * @method static ProjectResolver<Project> & RecordResolver<Project> oneById(string $id)
 * @method static ProjectResolver<Option<Project>> & OptionResolver<Project> optionalById(string $id)
 * @method static ProjectResolver<Collection<int, Project>> & CollectionResolver<Project> manyById(string ...$ids)
 * @method static ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<Project, ProjectResolver<Project> & RecordResolver<Project>, ProjectResolver<Option<Project>> & OptionResolver<Project>, ProjectResolver<Collection<int, Project>> & CollectionResolver<Project>, ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project>> listed()
 * @method static ScopedRecordSelection<Project, ProjectResolver<Project> & RecordResolver<Project>, ProjectResolver<Option<Project>> & OptionResolver<Project>, ProjectResolver<Collection<int, Project>> & CollectionResolver<Project>, ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project>> cataloguePage(string|null $afterId, int $limit)
 * @method static ScopedRecordSelection<Project, ProjectResolver<Project> & RecordResolver<Project>, ProjectResolver<Option<Project>> & OptionResolver<Project>, ProjectResolver<Collection<int, Project>> & CollectionResolver<Project>, ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project>> withKey(string $key)
 * @method static ProjectResolver<Option<Project>> localWhenMade()
 * @method static ProjectResolver<array<string, string>> labelsFor(list<string> $ids)
 * @method static ProjectResolver<bool> existsWithKey(string $key)
 */
class ProjectResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ProjectResolverMakers<T>
     */
    use ProjectResolverMakers;

    /**
     * Every connected project, by label, without those whose folder the owner removed; an installation connects a handful.
     *
     * @return ScopedRecordSelection<Project, ProjectResolver<Project> & RecordResolver<Project>, ProjectResolver<Option<Project>> & OptionResolver<Project>, ProjectResolver<Collection<int, Project>> & CollectionResolver<Project>, ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project>>
     */
    protected static function scopeListed(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withoutRemovedFolder()->inLabelOrder());
    }

    /**
     * A page of the installation owner's projects in id order, after this id: the catalogue every agent may list, whatever its own project.
     *
     * @return ScopedRecordSelection<Project, ProjectResolver<Project> & RecordResolver<Project>, ProjectResolver<Option<Project>> & OptionResolver<Project>, ProjectResolver<Collection<int, Project>> & CollectionResolver<Project>, ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project>>
     */
    protected static function scopeCataloguePage(string|null $afterId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inIdOrder()->afterId($afterId)->limit($limit));
    }

    /**
     * The project under the key; none before it is made.
     *
     * @return ScopedRecordSelection<Project, ProjectResolver<Project> & RecordResolver<Project>, ProjectResolver<Option<Project>> & OptionResolver<Project>, ProjectResolver<Collection<int, Project>> & CollectionResolver<Project>, ProjectResolver<LengthAwarePaginator<int, Project>> & PaginatorResolver<Project>>
     */
    protected static function scopeWithKey(string $key): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withKey($key));
    }

    /**
     * The journal's own project, none before it is made.
     *
     * @return ProjectResolver<Option<Project>>
     */
    protected static function scopeLocalWhenMade(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLocalWhenMade($query));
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
    protected static function scopeLabelsFor(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLabelsFor($query, $ids));
    }

    /**
     * @param  JournalBuilder<Project>  $query
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    private static function readLabelsFor(JournalBuilder $query, array $ids): array
    {
        return $query->whereKey($ids)->limit(max(count($ids), 1))->pluck('label', 'id')->all();
    }

    /**
     * Whether a project with this key exists.
     *
     * @return ProjectResolver<bool>
     */
    protected static function scopeExistsWithKey(string $key): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readExistsWithKey($query, $key));
    }

    /**
     * @param  JournalBuilder<Project>  $query
     */
    private static function readExistsWithKey(JournalBuilder $query, string $key): bool
    {
        return $query->withKey($key)->exists();
    }
}
