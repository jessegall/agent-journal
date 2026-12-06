<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Resolvers\Generated\PlanReviewEditionResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PlanReviewEdition records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PlanReviewEditionResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<PlanReviewEdition>
 *
 * @method static PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition> oneById(string $id)
 * @method static PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition> optionalById(string $id)
 * @method static PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition> manyById(string ...$ids)
 * @method static PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>> requestedFor(string $planId)
 * @method static ScopedRecordSelection<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>> numberedIn(string $planId, int $number)
 * @method static ScopedRecordSelection<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>> latestFor(string $planId)
 * @method static ScopedRecordSelection<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>> latestApprovalFor(string $planId)
 * @method static ScopedRecordSelection<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>> currentApprovalFor(string $planId)
 * @method static PlanReviewEditionResolver<int> nextNumberFor(Plan $plan)
 */
class PlanReviewEditionResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use PlanReviewEditionResolverMakers<T>
     */
    use PlanReviewEditionResolverMakers;

    /**
     * The plan's edition still asked for, if any.
     *
     * @return ScopedRecordSelection<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>>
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
     * @return ScopedRecordSelection<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>>
     */
    protected static function scopeNumberedIn(string $planId, int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPlan($planId)->numbered($number));
    }

    /**
     * The plan's latest edition, whatever its state, if any.
     *
     * @return ScopedRecordSelection<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>>
     */
    protected static function scopeLatestFor(string $planId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPlan($planId)->newestNumberFirst());
    }

    /**
     * The plan's latest approved edition, current or historical, if any.
     *
     * @return ScopedRecordSelection<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>>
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
     * @return ScopedRecordSelection<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>>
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
