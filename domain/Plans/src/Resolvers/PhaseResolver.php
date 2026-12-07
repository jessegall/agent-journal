<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Records\Contracts\Numbered;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Plans\Models\Phase;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Phase records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Phase>
 *
 * @method PhaseResolver one(string $id)
 * @method PhaseResolver option(string $id)
 * @method PhaseResolver collection(string ...$ids)
 * @method PhaseResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection numberedInPlanId(string $planId, int $number)
 * @method PhaseResolver currentNumbersFor(list $planIds)
 * @method PhaseResolver headingsIn(string $planId, int $after, int $limit)
 * @method ScopedRecordSelection holdingTask(string $taskId)
 * @method PhaseResolver existingIdsAmong(list $ids)
 * @method ScopedRecordSelection forPlans(list $ids)
 */
class PhaseResolver extends ModelResolver
{
    /**
     * @return class-string<Phase>
     */
    public static function modelClass(): string
    {
        return Phase::class;
    }

    /**
     * The phase with this number in the plan, counted within the plan; none is refused as unavailable.
     *
     * @return ScopedRecordSelection<Phase>
     */
    protected static function scopeNumberedInPlanId(string $planId, int $number): ScopedRecordSelection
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
    protected static function scopeCurrentNumbersFor(array $planIds): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCurrentNumbersFor($query, $planIds));
    }

    /**
     * @param  JournalBuilder<Phase>  $query
     * @param  list<string>  $planIds
     * @return array<string, int>
     */
    private static function readCurrentNumbersFor(JournalBuilder $query, array $planIds): array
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
    protected static function scopeHeadingsIn(string $planId, int $after, int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHeadingsIn($query, $planId, $after, $limit));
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
     * The phases that hold any of these tasks, with their tasks.
     *
     * @param  list<string>  $taskIds
     * @return ScopedRecordSelection<Phase>
     */
    protected static function scopeHoldingAnyTask(array $taskIds): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereHas('phaseTasks', static fn ($placed) => $placed->ofTasks($taskIds))
            ->with('phaseTasks'));
    }

    /**
     * The phase that holds the task, with its plan.
     *
     * @return ScopedRecordSelection<Phase>
     */
    protected static function scopeHoldingTask(string $taskId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->holdingTask($taskId)->withPlan());
    }

    /**
     * Which of these ids name a phase.
     *
     * @param  list<string>  $ids
     * @return PhaseResolver<list<string>>
     */
    protected static function scopeExistingIdsAmong(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readExistingIdsAmong($query, $ids));
    }

    /**
     * @param  JournalBuilder<Phase>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readExistingIdsAmong(JournalBuilder $query, array $ids): array
    {
        $foundIds = $query->whereKey($ids)->pluck('id')->all();

        return self::idsOf($foundIds);
    }

    /**
     * The phases of these plans with only their plan, number and title.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Phase>
     */
    protected static function scopeForPlans(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofPlans($ids)
            ->select(['plan_id', 'number', 'title']));
    }
}
