<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ProfileRunResolver by name, written by tools/refactoring/resolver-scopes.php.
 *
 * @code-commandments-generated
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
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }

    public function ofWork(string $work): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $work) => $query->ofWork($work), $work));
    }

    public function underTrigger(string $reference): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $reference) => $query->underTrigger($reference), $reference));
    }

    public function unfinished(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->unfinished()));
    }

    public function finished(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->finished()));
    }

    public function ofSameRunnerAndWorkAs(self $run): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, self $run) => $query->ofSameRunnerAndWorkAs($run), $run));
    }

    public function beforeInSequence(int $sequence): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $sequence) => $query->beforeInSequence($sequence), $sequence));
    }

    public function newestSequenceFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestSequenceFirst()));
    }

    public function acrossActors(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->acrossActors()));
    }

    public function ownedBy(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->ownedBy($actor), $actor));
    }

    public function byActor(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->byActor($actor), $actor));
    }

    public function forActor(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->forActor()));
    }

    public function acrossOwners(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->acrossOwners()));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $moment));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function withId(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $ids));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }
}
