<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ProjectExportAttemptResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ProjectExportAttemptResolverScopes
{
    public const Closure EXPIRED_AT = self::scopeExpiredAt(...);

    public const Closure WAITING_ON = self::scopeWaitingOn(...);

    public const Closure WAITING_ON_CODE_OF_ANY_ACTOR = self::scopeWaitingOnCodeOfAnyActor(...);

    public const Closure OPEN_BATCH = self::scopeOpenBatch(...);

    public const Closure OPEN = self::scopeOpen(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure REPORTED_WITH = self::scopeReportedWith(...);

    public const Closure ACROSS_ACTORS = self::scopeAcrossActors(...);

    public const Closure OWNED_BY = self::scopeOwnedBy(...);

    public const Closure BY_ACTOR = self::scopeByActor(...);

    public const Closure FOR_ACTOR = self::scopeForActor(...);

    public const Closure ACROSS_OWNERS = self::scopeAcrossOwners(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeExpiredAt(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now) => $query->expiredAt($now), $input->now);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWaitingOn(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $codeDigest) => $query->waitingOn($codeDigest), $input->codeDigest);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWaitingOnCodeOfAnyActor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->waitingOnCodeOfAnyActor($digest), $input->digest);
    }

    public static function scopeOpenBatch(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->openBatch());
    }

    public static function scopeOpen(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->open());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeReportedWith(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $codeDigest) => $query->reportedWith($codeDigest), $input->codeDigest);
    }

    public static function scopeAcrossActors(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossActors());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOwnedBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->ownedBy($actor), $input->actor);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeByActor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->byActor($actor), $input->actor);
    }

    public static function scopeForActor(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->forActor());
    }

    public static function scopeAcrossOwners(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossOwners());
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

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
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
