<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Models\Support\JournalBuilder;
use App\Sharing\Enums\GatewayOperationType;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ShareGatewayOperationResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ShareGatewayOperationResolverScopes
{
    public const Closure NEXT_CLAIMABLE = self::scopeNextClaimable(...);

    public const Closure CLAIMABLE = self::scopeClaimable(...);

    public const Closure UNFINISHED = self::scopeUnfinished(...);

    /**
     * Reads configurationId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_CONFIGURATION = self::scopeOfConfiguration(...);

    /**
     * Reads type (GatewayOperationType) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_TYPE = self::scopeOfType(...);

    /**
     * Reads runId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CLAIMED_BY_OTHER_THAN = self::scopeClaimedByOtherThan(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_CONFIGURATIONS = self::scopeOfConfigurations(...);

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

    public static function scopeNextClaimable(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->nextClaimable());
    }

    public static function scopeClaimable(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->claimable());
    }

    public static function scopeUnfinished(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unfinished());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfConfiguration(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $configurationId) => $query->ofConfiguration($configurationId), $input->configurationId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfType(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, GatewayOperationType $type) => $query->ofType($type), $input->type);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeClaimedByOtherThan(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->claimedByOtherThan($runId), $input->runId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfConfigurations(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->ofConfigurations($ids), $input->ids);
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

    public function nextClaimable(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->nextClaimable()));
    }

    public function claimable(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->claimable()));
    }

    public function unfinished(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->unfinished()));
    }

    public function ofConfiguration(string $configurationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $configurationId) => $query->ofConfiguration($configurationId), $configurationId));
    }

    public function ofType(GatewayOperationType $type): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, GatewayOperationType $type) => $query->ofType($type), $type));
    }

    public function claimedByOtherThan(string $runId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->claimedByOtherThan($runId), $runId));
    }

    public function ofConfigurations(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->ofConfigurations($ids), $ids));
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

    public function ofShareGatewayConfiguration(string $shareGatewayConfigurationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shareGatewayConfigurationId) => $query->whereRelatedKey('shareGatewayConfiguration', $shareGatewayConfigurationId), $shareGatewayConfigurationId));
    }
}
