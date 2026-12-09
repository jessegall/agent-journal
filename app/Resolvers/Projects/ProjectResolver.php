<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Models\Support\JournalBuilder;
use App\Projects\Models\Project;
use App\Resolvers\Projects\Concerns\ProjectResolverIdeSupport;
use App\Resolvers\Projects\Scopes\ProjectResolverScopes;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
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
    use ProjectResolverIdeSupport;
    use ProjectResolverScopes;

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
     * Every connected project, by label, without those whose folder the owner removed; an installation connects a handful.
     *
     * @return ScopedRecordSelection<Project>
     */
    public static function listed(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withoutRemovedFolder()->inLabelOrder());
    }
}
