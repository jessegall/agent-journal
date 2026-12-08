<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Records\Contracts\Numbered;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Plans\Exceptions\PhaseMissing;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\Scopes\PhaseResolverScopes;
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
 */
class PhaseResolver extends ModelResolver
{
    use PhaseResolverScopes;

    /**
     * @return class-string<Phase>
     */
    public static function modelClass(): string
    {
        return Phase::class;
    }

    /**
     * The Phase of the id; a missing one is refused by name.
     *
     * @return PhaseResolver<Phase>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Phase of the id, or none.
     *
     * @return PhaseResolver<Option<Phase>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Phase of the ids, in key order; a missing one is refused by name.
     *
     * @return PhaseResolver<Collection<int, Phase>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    protected static function missing(string $id): PhaseMissing
    {
        return PhaseMissing::withId($id);
    }

    /**
     * The phase with this number in the plan, counted within the plan; none is refused as unavailable.
     *
     * @return ScopedRecordSelection<Phase>
     */
    public static function numberedInPlanId(string $planId, int $number): ScopedRecordSelection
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
    public static function currentNumbersFor(array $planIds): self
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
    public static function headingsIn(string $planId, int $after, int $limit): self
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
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Phase>
     */
    public static function holdingAnyTask(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->holdingAnyTask($ids)->with('phaseTasks'));
    }

    /**
     * The phase that holds the task, with its plan.
     *
     * @return ScopedRecordSelection<Phase>
     */
    public static function holdingTask(string $taskId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->holdingTask($taskId)->withPlan());
    }

    /**
     * Which of these ids name a phase.
     *
     * @param  list<string>  $ids
     * @return PhaseResolver<list<string>>
     */
    public static function existingIdsAmong(array $ids): self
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
    public static function forPlans(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->ofPlans($ids)
            ->select(['plan_id', 'number', 'title']));
    }
}
