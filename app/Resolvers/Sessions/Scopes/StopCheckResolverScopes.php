<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions\Scopes;

use App\Models\Support\JournalBuilder;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\Enums\StopCheckStatus;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of StopCheckResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait StopCheckResolverScopes
{
    /**
     * Reads stop (StopIdentity) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_STOP_IN_ANY_SESSION = self::scopeOfStopInAnySession(...);

    /**
     * Reads stop (StopIdentity) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_STOP = self::scopeOfStop(...);

    /**
     * Reads ids (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_SESSIONS = self::scopeOfSessions(...);

    /**
     * Reads status (StopCheckStatus) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_STATE = self::scopeInState(...);

    public const Closure SETTLED = self::scopeSettled(...);

    public const Closure CERTIFICATION_BATCH = self::scopeCertificationBatch(...);

    public const Closure UNCERTIFIED = self::scopeUncertified(...);

    public const Closure ACROSS_SESSIONS = self::scopeAcrossSessions(...);

    public const Closure WITH_RESULTS = self::scopeWithResults(...);

    /**
     * Reads instructionId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UNDER_RUN_INSTRUCTION = self::scopeUnderRunInstruction(...);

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
    public static function scopeOfStopInAnySession(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StopIdentity $stop) => $query->ofStopInAnySession($stop), $input->stop);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfStop(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StopIdentity $stop) => $query->ofStop($stop), $input->stop);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfSessions(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->ofSessions($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInState(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, StopCheckStatus $status) => $query->inState($status), $input->status);
    }

    public static function scopeSettled(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->settled());
    }

    public static function scopeCertificationBatch(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->certificationBatch());
    }

    public static function scopeUncertified(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->uncertified());
    }

    public static function scopeAcrossSessions(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossSessions());
    }

    public static function scopeWithResults(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withResults());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUnderRunInstruction(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $instructionId) => $query->underRunInstruction($instructionId), $input->instructionId);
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
