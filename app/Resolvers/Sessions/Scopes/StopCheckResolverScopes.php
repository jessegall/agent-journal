<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions\Scopes;

use App\Models\Support\JournalBuilder;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\Enums\StopCheckStatus;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of StopCheckResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait StopCheckResolverScopes
{
    public const Closure OF_STOP_IN_ANY_SESSION = self::scopeOfStopInAnySession(...);

    public const Closure OF_STOP = self::scopeOfStop(...);

    public const Closure OF_SESSIONS = self::scopeOfSessions(...);

    public const Closure IN_STATE = self::scopeInState(...);

    public const Closure SETTLED = self::scopeSettled(...);

    public const Closure CERTIFICATION_BATCH = self::scopeCertificationBatch(...);

    public const Closure UNCERTIFIED = self::scopeUncertified(...);

    public const Closure ACROSS_SESSIONS = self::scopeAcrossSessions(...);

    public const Closure WITH_RESULTS = self::scopeWithResults(...);

    public const Closure UNDER_RUN_INSTRUCTION = self::scopeUnderRunInstruction(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfStopInAnySession(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StopIdentity $stop) => $query->ofStopInAnySession($stop), $input->stop);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfStop(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StopIdentity $stop) => $query->ofStop($stop), $input->stop);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfSessions(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->ofSessions($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInState(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StopCheckStatus $status) => $query->inState($status), $input->status);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeSettled(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->settled());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCertificationBatch(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->certificationBatch());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUncertified(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->uncertified());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAcrossSessions(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossSessions());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithResults(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withResults());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnderRunInstruction(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $instructionId) => $query->underRunInstruction($instructionId), $input->instructionId);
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
