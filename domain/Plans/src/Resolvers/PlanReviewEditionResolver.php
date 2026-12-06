<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanReviewEdition;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PlanReviewEdition records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PlanReviewEdition>
 *
 * @method PlanReviewEditionResolver one(string $id)
 * @method PlanReviewEditionResolver option(string $id)
 * @method PlanReviewEditionResolver collection(string ...$ids)
 * @method PlanReviewEditionResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection requestedFor(string $planId)
 * @method ScopedRecordSelection numberedIn(string $planId, int $number)
 * @method ScopedRecordSelection latestFor(string $planId)
 * @method ScopedRecordSelection latestApprovalFor(string $planId)
 * @method ScopedRecordSelection currentApprovalFor(string $planId)
 * @method PlanReviewEditionResolver nextNumberFor(Plan $plan)
 */
class PlanReviewEditionResolver extends ModelResolver
{
    /**
     * @return class-string<PlanReviewEdition>
     */
    public static function modelClass(): string
    {
        return PlanReviewEdition::class;
    }

    /**
     * The plan's edition still asked for, if any.
     *
     * @return ScopedRecordSelection<PlanReviewEdition>
     */
    protected static function scopeRequestedFor(string $planId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofPlan($planId)
            ->inState(PlanReviewStatus::Requested)
            ->newestNumberFirst());
    }

    /**
     * The plan's edition with this number, if any.
     *
     * @return ScopedRecordSelection<PlanReviewEdition>
     */
    protected static function scopeNumberedIn(string $planId, int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPlan($planId)->numbered($number));
    }

    /**
     * The plan's latest edition, whatever its state, if any.
     *
     * @return ScopedRecordSelection<PlanReviewEdition>
     */
    protected static function scopeLatestFor(string $planId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPlan($planId)->newestNumberFirst());
    }

    /**
     * The plan's latest approved edition, current or historical, if any.
     *
     * @return ScopedRecordSelection<PlanReviewEdition>
     */
    protected static function scopeLatestApprovalFor(string $planId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofPlan($planId)
            ->inState(PlanReviewStatus::Approved)
            ->newestNumberFirst());
    }

    /**
     * The plan's latest approved edition that still matches the plan, if any.
     *
     * @return ScopedRecordSelection<PlanReviewEdition>
     */
    protected static function scopeCurrentApprovalFor(string $planId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPlan($planId)->inState(PlanReviewStatus::Approved)->current()
            ->newestNumberFirst());
    }

    /**
     * The number the plan's next review edition takes.
     *
     * @return PlanReviewEditionResolver<int>
     */
    protected static function scopeNextNumberFor(Plan $plan): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNextNumberFor($query, $plan));
    }

    /**
     * @param  JournalBuilder<PlanReviewEdition>  $query
     */
    private static function readNextNumberFor(JournalBuilder $query, Plan $plan): int
    {
        return (int) $query->ofPlan($plan->id)->max('number') + 1;
    }
}
