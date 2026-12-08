<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Models\Support\JournalBuilder;
use App\Sharing\Enums\GatewayOperationType;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ShareGatewayOperationResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ShareGatewayOperationResolverScopes
{
    public const Closure NEXT_CLAIMABLE = self::scopeNextClaimable(...);

    public const Closure CLAIMABLE = self::scopeClaimable(...);

    public const Closure UNFINISHED = self::scopeUnfinished(...);

    public const Closure OF_CONFIGURATION = self::scopeOfConfiguration(...);

    public const Closure OF_TYPE = self::scopeOfType(...);

    public const Closure CLAIMED_BY_OTHER_THAN = self::scopeClaimedByOtherThan(...);

    public const Closure OF_CONFIGURATIONS = self::scopeOfConfigurations(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNextClaimable(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->nextClaimable());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeClaimable(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->claimable());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnfinished(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unfinished());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfConfiguration(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $configurationId) => $query->ofConfiguration($configurationId), $input->configurationId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfType(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, GatewayOperationType $type) => $query->ofType($type), $input->type);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeClaimedByOtherThan(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->claimedByOtherThan($runId), $input->runId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfConfigurations(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->ofConfigurations($ids), $input->ids);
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

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedAfter(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUpdatedSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
