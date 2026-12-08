<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of SequenceResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait SequenceResolverScopes
{
    public const Closure WITH_NAME = self::scopeWithName(...);

    public const Closure NEWEST_CREATED_FIRST = self::scopeNewestCreatedFirst(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    public const Closure IN_PROJECT = self::scopeInProject(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithName(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $name) => $query->withName($name), $input->name);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestCreatedFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestCreatedFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAcrossProjects(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInProject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $input->projectId);
    }
}
