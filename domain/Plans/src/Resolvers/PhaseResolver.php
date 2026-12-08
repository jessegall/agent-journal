<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Records\Contracts\Numbered;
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
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return PhaseResolver<Collection<int, Phase>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    protected static function missing(string $id): PhaseMissing
    {
        return PhaseMissing::withId($id);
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
        $phases = $query->ofPlans($planIds)->get(['plan_id', 'number', 'finished_tasks', 'total_tasks']);

        return $phases->groupBy('plan_id')->map(self::currentNumberOf(...))->all();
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
        return self::withScope(static fn (JournalBuilder $query) => $query->holdingTask($taskId)->with('plan'));
    }

    /**
     * The number of a plan's first unfinished phase, or of its last phase when every one is finished.
     *
     * @param  Collection<int, Phase>  $phases
     */
    private static function currentNumberOf(Collection $phases): int
    {
        $unfinished = $phases->filter(static fn (Phase $phase) => $phase->finished_tasks < $phase->total_tasks);

        if ($unfinished->isNotEmpty()) {
            return (int) $unfinished->min('number');
        }

        return (int) $phases->max('number');
    }
}
