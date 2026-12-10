<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ShareGatewayConfigurationResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ShareGatewayConfigurationResolverScopes
{
    /**
     * Reads runId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HAVING_OPEN_ENDPOINTS_OF = self::scopeHavingOpenEndpointsOf(...);

    /**
     * Reads runId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HAVING_ENDPOINTS_RUNNING_OUTSIDE = self::scopeHavingEndpointsRunningOutside(...);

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
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHavingOpenEndpointsOf(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->havingOpenEndpointsOf($runId), $input->runId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHavingEndpointsRunningOutside(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->havingEndpointsRunningOutside($runId), $input->runId);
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
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }

    public function havingOpenEndpointsOf(string $runId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->havingOpenEndpointsOf($runId), $runId));
    }

    public function havingEndpointsRunningOutside(string $runId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->havingEndpointsRunningOutside($runId), $runId));
    }

    public function defaultOtherThan(string $configurationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $configurationId) => $query->defaultOtherThan($configurationId), $configurationId));
    }

    public function enabled(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->enabled()));
    }

    public function reopenBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->reopenBatch()));
    }

    public function forGateway(string $gatewayKey): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $gatewayKey) => $query->forGateway($gatewayKey), $gatewayKey));
    }

    public function newestVersion(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestVersion()));
    }

    public function markedDefault(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->markedDefault()));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $moment));
    }

    public function withId(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $ids));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }

    public function forShareGatewayOperation(string $shareGatewayOperationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shareGatewayOperationId) => $query->whereRelatedKey('shareGatewayOperations', $shareGatewayOperationId), $shareGatewayOperationId));
    }

    public function forSharePreview(string $sharePreviewId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $sharePreviewId) => $query->whereRelatedKey('sharePreviews', $sharePreviewId), $sharePreviewId));
    }

    public function forShare(string $shareId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shareId) => $query->whereRelatedKey('shares', $shareId), $shareId));
    }
}
