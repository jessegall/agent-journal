<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Resolvers\Generated\PlanReviewEditionResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PlanReviewEdition records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PlanReviewEditionResolverMakers, which make:resolver rewrites.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<PlanReviewEdition>
 */
class PlanReviewEditionResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use PlanReviewEditionResolverMakers<T>
     */
    use PlanReviewEditionResolverMakers;

    /**
     * The plan's edition still asked for, if any.
     *
     * @return ScopedRecords<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>>
     */
    public static function requestedOf(string $planId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPlan($planId)->inState(PlanReviewStatus::Requested)->newestNumberFirst());
    }

    /**
     * The plan's edition with this number, if any.
     *
     * @return ScopedRecords<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>>
     */
    public static function numberedIn(string $planId, int $number): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPlan($planId)->numbered($number));
    }

    /**
     * The plan's latest edition, whatever its state, if any.
     *
     * @return ScopedRecords<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>>
     */
    public static function latestOf(string $planId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPlan($planId)->newestNumberFirst());
    }

    /**
     * The plan's latest approved edition, current or historical, if any.
     *
     * @return ScopedRecords<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>>
     */
    public static function latestApprovalOf(string $planId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPlan($planId)->inState(PlanReviewStatus::Approved)->newestNumberFirst());
    }

    /**
     * The plan's latest approved edition that still matches the plan, if any.
     *
     * @return ScopedRecords<PlanReviewEdition, PlanReviewEditionResolver<PlanReviewEdition> & RecordResolver<PlanReviewEdition>, PlanReviewEditionResolver<Option<PlanReviewEdition>> & OptionResolver<PlanReviewEdition>, PlanReviewEditionResolver<Collection<int, PlanReviewEdition>> & CollectionResolver<PlanReviewEdition>, PlanReviewEditionResolver<LengthAwarePaginator<int, PlanReviewEdition>> & PaginatorResolver<PlanReviewEdition>>
     */
    public static function currentApprovalOf(string $planId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPlan($planId)->inState(PlanReviewStatus::Approved)->current()
            ->newestNumberFirst());
    }
}
