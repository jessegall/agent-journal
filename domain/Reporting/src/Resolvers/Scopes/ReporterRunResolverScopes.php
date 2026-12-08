<?php

declare(strict_types=1);

namespace Domain\Reporting\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ReporterRunResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ReporterRunResolverScopes
{
    public const Closure OF_REPORTER = self::scopeOfReporter(...);

    public const Closure RUNNING = self::scopeRunning(...);

    public const Closure FILED = self::scopeFiled(...);

    public const Closure STARTED_SINCE = self::scopeStartedSince(...);

    public const Closure NEWEST_WINDOW_FIRST = self::scopeNewestWindowFirst(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfReporter(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $reporter) => $query->ofReporter($reporter), $input->reporter);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeRunning(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->running());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeFiled(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->filed());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeStartedSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->startedSince($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestWindowFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestWindowFirst());
    }
}
