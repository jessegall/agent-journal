<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Records\Contracts\Numbered;
use App\Records\Exceptions\RecordUnavailable;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\Generated\PhaseResolverMakers;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Phase records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PhaseResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Phase>
 *
 * @method static ScopedRecords<Phase, PhaseResolver<Phase> & RecordResolver<Phase>, PhaseResolver<Option<Phase>> & OptionResolver<Phase>, PhaseResolver<Collection<int, Phase>> & CollectionResolver<Phase>, PhaseResolver<LengthAwarePaginator<int, Phase>> & PaginatorResolver<Phase>> numberedInPlanId(string $planId, int $number)
 * @method static ScopedRecords<Phase, PhaseResolver<Phase> & RecordResolver<Phase>, PhaseResolver<Option<Phase>> & OptionResolver<Phase>, PhaseResolver<Collection<int, Phase>> & CollectionResolver<Phase>, PhaseResolver<LengthAwarePaginator<int, Phase>> & PaginatorResolver<Phase>> holdingTask(string $taskId)
 * @method static ScopedRecords<Phase, PhaseResolver<Phase> & RecordResolver<Phase>, PhaseResolver<Option<Phase>> & OptionResolver<Phase>, PhaseResolver<Collection<int, Phase>> & CollectionResolver<Phase>, PhaseResolver<LengthAwarePaginator<int, Phase>> & PaginatorResolver<Phase>> ofPlanByNumber(string $planId)
 * @method static ScopedRecords<Phase, PhaseResolver<Phase> & RecordResolver<Phase>, PhaseResolver<Option<Phase>> & OptionResolver<Phase>, PhaseResolver<Collection<int, Phase>> & CollectionResolver<Phase>, PhaseResolver<LengthAwarePaginator<int, Phase>> & PaginatorResolver<Phase>> keyShared(string $id)
 * @method static ScopedRecords<Phase, PhaseResolver<Phase> & RecordResolver<Phase>, PhaseResolver<Option<Phase>> & OptionResolver<Phase>, PhaseResolver<Collection<int, Phase>> & CollectionResolver<Phase>, PhaseResolver<LengthAwarePaginator<int, Phase>> & PaginatorResolver<Phase>> titlesOfPlans(list<string> $planIds)
 */
class PhaseResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use PhaseResolverMakers<T>
     */
    use PhaseResolverMakers;

    /**
     * The phase with this number in the plan, counted within the plan; none is refused as unavailable.
     *
     * @return ScopedRecords<Phase, PhaseResolver<Phase> & RecordResolver<Phase>, PhaseResolver<Option<Phase>> & OptionResolver<Phase>, PhaseResolver<Collection<int, Phase>> & CollectionResolver<Phase>, PhaseResolver<LengthAwarePaginator<int, Phase>> & PaginatorResolver<Phase>>
     */
    protected static function scopeNumberedInPlanId(string $planId, int $number): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofPlan($planId)
            ->numbered($number))
            ->refusing(RecordUnavailable::numbered('phase', $number));
    }

    /**
     * The current phase's number of each plan that has phases, read from the phase tallies in one grouped query: the
     * first phase with fewer finished tasks than tasks, else the last; zero of zero counts as complete.
     *
     * @param  list<string>  $planIds
     * @return PhaseResolver<array<string, int>>
     */
    public static function currentNumbersOf(array $planIds): self
    {
        return new self(static fn (JournalBuilder $query) => self::readCurrentNumbersOf($query, $planIds));
    }

    /**
     * @param  JournalBuilder<Phase>  $query
     * @param  list<string>  $planIds
     * @return array<string, int>
     */
    private static function readCurrentNumbersOf(JournalBuilder $query, array $planIds): array
    {
        return $query->ofPlans($planIds)
            ->selectRaw(
                'plan_id, coalesce(min(case when finished_tasks < total_tasks then number end), max(number)) as current',
            )
            ->perPlan()
            ->pluck('current', 'plan_id')
            ->map(fn (mixed $number) => (int) $number)
            ->all();
    }

    /**
     * At most limit of the plan's phases after the phase numbered after, in the plan's order, with their tallies.
     *
     * @return PhaseResolver<EloquentCollection<int, Phase>>
     */
    public static function headingsIn(string $planId, int $after, int $limit): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHeadingsIn($query, $planId, $after, $limit));
    }

    /**
     * @param  JournalBuilder<Phase>  $query
     * @return EloquentCollection<int, Phase>
     */
    private static function readHeadingsIn(
        JournalBuilder $query,
        string $planId,
        int $after,
        int $limit,
    ): EloquentCollection {
        return $query->ofPlan($planId)->numberedAfter($after)->inNumberOrder()->limit($limit)->get();
    }

    /**
     * The phase that holds the task, with its plan.
     *
     * @return ScopedRecords<Phase, PhaseResolver<Phase> & RecordResolver<Phase>, PhaseResolver<Option<Phase>> & OptionResolver<Phase>, PhaseResolver<Collection<int, Phase>> & CollectionResolver<Phase>, PhaseResolver<LengthAwarePaginator<int, Phase>> & PaginatorResolver<Phase>>
     */
    protected static function scopeHoldingTask(string $taskId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->holdingTask($taskId)->withPlan());
    }

    /**
     * The plan's phases in their order.
     *
     * @return ScopedRecords<Phase, PhaseResolver<Phase> & RecordResolver<Phase>, PhaseResolver<Option<Phase>> & OptionResolver<Phase>, PhaseResolver<Collection<int, Phase>> & CollectionResolver<Phase>, PhaseResolver<LengthAwarePaginator<int, Phase>> & PaginatorResolver<Phase>>
     */
    protected static function scopeOfPlanByNumber(string $planId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPlan($planId)->byNumber());
    }

    /**
     * The phase read under a key share lock, so it cannot be deleted while it is assigned.
     *
     * @return ScopedRecords<Phase, PhaseResolver<Phase> & RecordResolver<Phase>, PhaseResolver<Option<Phase>> & OptionResolver<Phase>, PhaseResolver<Collection<int, Phase>> & CollectionResolver<Phase>, PhaseResolver<LengthAwarePaginator<int, Phase>> & PaginatorResolver<Phase>>
     */
    protected static function scopeKeyShared(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id)->lock('for key share'));
    }

    /**
     * Which of these ids name a phase.
     *
     * @param  list<string>  $ids
     * @return PhaseResolver<list<string>>
     */
    public static function existingIdsAmong(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readExistingIdsAmong($query, $ids));
    }

    /**
     * @param  JournalBuilder<Phase>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readExistingIdsAmong(JournalBuilder $query, array $ids): array
    {
        $foundIds = $query->whereKey($ids)->pluck('id')->all();

        return array_values(array_map(strval(...), $foundIds));
    }

    /**
     * The phases of these plans with only their plan, number and title.
     *
     * @param  list<string>  $planIds
     * @return ScopedRecords<Phase, PhaseResolver<Phase> & RecordResolver<Phase>, PhaseResolver<Option<Phase>> & OptionResolver<Phase>, PhaseResolver<Collection<int, Phase>> & CollectionResolver<Phase>, PhaseResolver<LengthAwarePaginator<int, Phase>> & PaginatorResolver<Phase>>
     */
    protected static function scopeTitlesOfPlans(array $planIds): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofPlans($planIds)
            ->select(['plan_id', 'number', 'title']));
    }
}
