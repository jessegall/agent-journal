<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ProfileRunResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ProfileRunResolverScopes
{
    /**
     * Reads work (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_WORK = self::scopeOfWork(...);

    /**
     * Reads reference (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UNDER_TRIGGER = self::scopeUnderTrigger(...);

    public const Closure UNFINISHED = self::scopeUnfinished(...);

    public const Closure FINISHED = self::scopeFinished(...);

    /**
     * Reads run (self) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_SAME_RUNNER_AND_WORK_AS = self::scopeOfSameRunnerAndWorkAs(...);

    /**
     * Reads sequence (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure BEFORE_IN_SEQUENCE = self::scopeBeforeInSequence(...);

    public const Closure NEWEST_SEQUENCE_FIRST = self::scopeNewestSequenceFirst(...);

    public const Closure WITH_RESULTS = self::scopeWithResults(...);

    public const Closure ACROSS_ACTORS = self::scopeAcrossActors(...);

    /**
     * Reads actor (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OWNED_BY = self::scopeOwnedBy(...);

    /**
     * Reads actor (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure BY_ACTOR = self::scopeByActor(...);

    public const Closure FOR_ACTOR = self::scopeForActor(...);

    public const Closure ACROSS_OWNERS = self::scopeAcrossOwners(...);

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

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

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
    public static function scopeOfWork(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $work) => $query->ofWork($work), $input->work);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUnderTrigger(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $reference) => $query->underTrigger($reference), $input->reference);
    }

    public static function scopeUnfinished(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unfinished());
    }

    public static function scopeFinished(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->finished());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfSameRunnerAndWorkAs(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, self $run) => $query->ofSameRunnerAndWorkAs($run), $input->run);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeBeforeInSequence(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $sequence) => $query->beforeInSequence($sequence), $input->sequence);
    }

    public static function scopeNewestSequenceFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestSequenceFirst());
    }

    public static function scopeWithResults(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withResults());
    }

    public static function scopeAcrossActors(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossActors());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOwnedBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->ownedBy($actor), $input->actor);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeByActor(PropertyTarget $input): ClosureScope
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
