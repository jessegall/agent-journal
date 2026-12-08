<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ShareGatewayConfigurationResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ShareGatewayConfigurationResolverScopes
{
    /**
     * Reads runId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_OPEN_ENDPOINTS_OF = self::scopeWithOpenEndpointsOf(...);

    /**
     * Reads runId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ENDPOINTS_RUNNING_OUTSIDE = self::scopeWithEndpointsRunningOutside(...);

    /**
     * Reads configurationId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure DEFAULT_OTHER_THAN = self::scopeDefaultOtherThan(...);

    public const Closure ENABLED = self::scopeEnabled(...);

    public const Closure REOPEN_BATCH = self::scopeReopenBatch(...);

    /**
     * Reads gatewayKey (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_GATEWAY = self::scopeForGateway(...);

    public const Closure NEWEST_VERSION = self::scopeNewestVersion(...);

    public const Closure MARKED_DEFAULT = self::scopeMarkedDefault(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * Reads page (IdListPage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ON_ID_PAGE = self::scopeOnIdPage(...);

    /**
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AT_MOST = self::scopeAtMost(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithOpenEndpointsOf(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->withOpenEndpointsOf($runId), $input->runId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithEndpointsRunningOutside(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->withEndpointsRunningOutside($runId), $input->runId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeDefaultOtherThan(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $configurationId) => $query->defaultOtherThan($configurationId), $input->configurationId);
    }

    public static function scopeEnabled(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->enabled());
    }

    public static function scopeReopenBatch(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->reopenBatch());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForGateway(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $gatewayKey) => $query->forGateway($gatewayKey), $input->gatewayKey);
    }

    public static function scopeNewestVersion(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestVersion());
    }

    public static function scopeMarkedDefault(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->markedDefault());
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedAfter(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOnIdPage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->onIdPage($page), $input->page);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAtMost(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->atMost($limit), $input->limit);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
