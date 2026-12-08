<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of ShellCommandClassificationResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ShellCommandClassificationResolverScopes
{
    public const Closure OF_PROGRAM = self::scopeOfProgram(...);

    public const Closure OF_PROGRAMS = self::scopeOfPrograms(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    public const Closure IN_PROJECT = self::scopeInProject(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfProgram(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $program) => $query->ofProgram($program), $input->program);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfPrograms(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $programs) => $query->ofPrograms($programs), $input->programs);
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
