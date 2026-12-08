<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of ProcessOutputResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ProcessOutputResolverScopes
{
    public const Closure RUN_IDS = self::scopeRunIds(...);

    public const Closure OF_ACTOR = self::scopeOfActor(...);

    public const Closure NEWEST_NUMBER_FIRST = self::scopeNewestNumberFirst(...);

    public const Closure MOVED_ON = self::scopeMovedOn(...);

    public const Closure OF_RUN = self::scopeOfRun(...);

    public const Closure NUMBERED = self::scopeNumbered(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    public const Closure IN_PROJECT = self::scopeInProject(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeRunIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->runIds());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfActor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $actorId) => $query->ofActor($actorId), $input->actorId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestNumberFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestNumberFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeMovedOn(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->movedOn());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfRun(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->ofRun($runId), $input->runId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNumbered(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->numbered($number), $input->number);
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
