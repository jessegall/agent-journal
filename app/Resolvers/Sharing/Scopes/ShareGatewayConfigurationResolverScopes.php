<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of ShareGatewayConfigurationResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ShareGatewayConfigurationResolverScopes
{
    public const Closure WITH_OPEN_ENDPOINTS_OF = self::scopeWithOpenEndpointsOf(...);

    public const Closure WITH_ENDPOINTS_RUNNING_OUTSIDE = self::scopeWithEndpointsRunningOutside(...);

    public const Closure DEFAULT_OTHER_THAN = self::scopeDefaultOtherThan(...);

    public const Closure ENABLED = self::scopeEnabled(...);

    public const Closure REOPEN_BATCH = self::scopeReopenBatch(...);

    public const Closure FOR_GATEWAY = self::scopeForGateway(...);

    public const Closure MARKED_DEFAULT = self::scopeMarkedDefault(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithOpenEndpointsOf(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->withOpenEndpointsOf($runId), $input->runId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithEndpointsRunningOutside(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->withEndpointsRunningOutside($runId), $input->runId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeDefaultOtherThan(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $configurationId) => $query->defaultOtherThan($configurationId), $input->configurationId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeEnabled(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->enabled());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeReopenBatch(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->reopenBatch());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForGateway(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $gatewayKey) => $query->forGateway($gatewayKey), $input->gatewayKey);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeMarkedDefault(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->markedDefault());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOldestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }
}
