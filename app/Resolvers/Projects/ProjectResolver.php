<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Models\Support\JournalBuilder;
use App\Projects\Models\Project;
use App\Resolvers\Projects\Scopes\ProjectResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Project records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Project>
 */
class ProjectResolver extends ModelResolver
{
    use ProjectResolverScopes;

    /**
     * @return class-string<Project>
     */
    public static function modelClass(): string
    {
        return Project::class;
    }

    /**
     * The Project of the id; a missing one is refused by name.
     *
     * @return ProjectResolver<Project>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Project of the id, or none.
     *
     * @return ProjectResolver<Option<Project>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Project of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ProjectResolver<Collection<int, Project>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The project under the key; none before it is made.
     *
     * @return ScopedRecordSelection<Project>
     */
    public static function withKey(string $key): ScopedRecordSelection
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
     * A page of the installation owner's projects in id order, after this id: the catalogue every agent may list, whatever its own project.
     *
     * @return ScopedRecordSelection<Project>
     */
    public static function cataloguePage(string|null $afterId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->inIdOrder()
            ->afterId($afterId)
            ->limit($limit));
    }

    /**
     * Every connected project, by label, without those whose folder the owner removed; an installation connects a handful.
     *
     * @return ScopedRecordSelection<Project>
     */
    public static function listed(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withoutRemovedFolder()->inLabelOrder());
    }

    /**
     * The projects linked from a folder on another machine, newest first, with their folders.
     *
     * @return ScopedRecordSelection<Project>
     */
    public static function linkedFromHostMachines(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->havingLinkedFolder()
            ->with('linkedFolder')
            ->limit(100));
    }
}
