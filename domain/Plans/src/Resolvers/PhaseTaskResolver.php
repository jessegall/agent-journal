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
use Domain\Plans\Models\PhaseTask;
use Domain\Plans\Resolvers\Generated\PhaseTaskResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PhaseTask records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PhaseTaskResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<PhaseTask>
 *
 * @method static PhaseTaskResolver<PhaseTask> & RecordResolver<PhaseTask> oneById(string $id)
 * @method static PhaseTaskResolver<Option<PhaseTask>> & OptionResolver<PhaseTask> optionalById(string $id)
 * @method static PhaseTaskResolver<Collection<int, PhaseTask>> & CollectionResolver<PhaseTask> manyById(string ...$ids)
 * @method static PhaseTaskResolver<LengthAwarePaginator<int, PhaseTask>> & PaginatorResolver<PhaseTask> pageById(RecordPage $page, string ...$ids)
 * @method static PhaseTaskResolver<array<string, int>> phaseNumbersInPlan(string $planId)
 * @method static PhaseTaskResolver<array<string, list<string>>> taskIdsByPhase(list<string> $ids)
 * @method static PhaseTaskResolver<array<int, string>> pageFor(string $phaseId, int $afterPosition, int $limit)
 * @method static PhaseTaskResolver<int> countInPhase(string $phaseId)
 * @method static ScopedRecordSelection<PhaseTask, PhaseTaskResolver<PhaseTask> & RecordResolver<PhaseTask>, PhaseTaskResolver<Option<PhaseTask>> & OptionResolver<PhaseTask>, PhaseTaskResolver<Collection<int, PhaseTask>> & CollectionResolver<PhaseTask>, PhaseTaskResolver<LengthAwarePaginator<int, PhaseTask>> & PaginatorResolver<PhaseTask>> forTasks(list<string> $ids)
 * @method static PhaseTaskResolver<list<string>> taskIdsForPhases(list<string> $ids)
 * @method static PhaseTaskResolver<list<string>> taskIdsForPlan(string $planId)
 * @method static PhaseTaskResolver<list<string>> taskIdsForPhase(string $phaseId)
 * @method static ScopedRecordSelection<PhaseTask, PhaseTaskResolver<PhaseTask> & RecordResolver<PhaseTask>, PhaseTaskResolver<Option<PhaseTask>> & OptionResolver<PhaseTask>, PhaseTaskResolver<Collection<int, PhaseTask>> & CollectionResolver<PhaseTask>, PhaseTaskResolver<LengthAwarePaginator<int, PhaseTask>> & PaginatorResolver<PhaseTask>> forPhasesByPosition(list<string> $ids)
 */
class PhaseTaskResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use PhaseTaskResolverMakers<T>
     */
    use PhaseTaskResolverMakers;

    /**
     * The number of the phase each task of the plan is in, by task id, read once for the whole plan.
     *
     * @return PhaseTaskResolver<array<string, int>>
     */
    protected static function scopePhaseNumbersInPlan(string $planId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readPhaseNumbersInPlan($query, $planId));
    }

    /**
     * @param  JournalBuilder<PhaseTask>  $query
     * @return array<string, int>
     */
    private static function readPhaseNumbersInPlan(JournalBuilder $query, string $planId): array
    {
        $numbers = $query->inPlanOrder($planId)->pluck('phases.number', 'phase_tasks.task_id')->all();

        return array_map(intval(...), $numbers);
    }

    /**
     * The task ids of each of the phases, each phase's in its order, read in one query and keyed by phase id.
     *
     * @param  list<string>  $ids
     * @return PhaseTaskResolver<array<string, list<string>>>
     */
    protected static function scopeTaskIdsByPhase(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readTaskIdsByPhase($query, $ids));
    }

    /**
     * @param  JournalBuilder<PhaseTask>  $query
     * @param  list<string>  $phaseIds
     * @return array<string, list<string>>
     */
    private static function readTaskIdsByPhase(JournalBuilder $query, array $phaseIds): array
    {
        $taskIds = array_fill_keys($phaseIds, []);

        $phaseTasks = $query
            ->ofPhases($phaseIds)
            ->inPositionOrder()
            ->get(['phase_id', 'task_id']);

        foreach ($phaseTasks as $phaseTask) {
            $taskIds[$phaseTask->phase_id][] = (string) $phaseTask->task_id;
        }

        return $taskIds;
    }

    /**
     * At most limit task ids of the phase placed after the position, in the phase's order, keyed by position; the
     * phase's other places are never read.
     *
     * @return PhaseTaskResolver<array<int, string>>
     */
    protected static function scopePageFor(string $phaseId, int $afterPosition, int $limit): self
    {
        return self::reading(
            static fn (JournalBuilder $query) => self::readPageFor($query, $phaseId, $afterPosition, $limit),
        );
    }

    /**
     * @param  JournalBuilder<PhaseTask>  $query
     * @return array<int, string>
     */
    private static function readPageFor(JournalBuilder $query, string $phaseId, int $afterPosition, int $limit): array
    {
        return $query->ofPhase($phaseId)->placedAfter($afterPosition)->inPositionOrder()->limit($limit)
            ->pluck('task_id', 'position')
            ->map(fn (mixed $taskId) => (string) $taskId)
            ->all();
    }

    /**
     * How many tasks the phase holds.
     *
     * @return PhaseTaskResolver<int>
     */
    protected static function scopeCountInPhase(string $phaseId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountInPhase($query, $phaseId));
    }

    /**
     * @param  JournalBuilder<PhaseTask>  $query
     */
    private static function readCountInPhase(JournalBuilder $query, string $phaseId): int
    {
        return $query->ofPhase($phaseId)->count();
    }

    /**
     * The placements of these tasks in any phase.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<PhaseTask, PhaseTaskResolver<PhaseTask> & RecordResolver<PhaseTask>, PhaseTaskResolver<Option<PhaseTask>> & OptionResolver<PhaseTask>, PhaseTaskResolver<Collection<int, PhaseTask>> & CollectionResolver<PhaseTask>, PhaseTaskResolver<LengthAwarePaginator<int, PhaseTask>> & PaginatorResolver<PhaseTask>>
     */
    protected static function scopeForTasks(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofTasks($ids));
    }

    /**
     * The ids of the tasks these phases hold, by phase and then by place.
     *
     * @param  list<string>  $ids
     * @return PhaseTaskResolver<list<string>>
     */
    protected static function scopeTaskIdsForPhases(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readTaskIdsForPhases($query, $ids));
    }

    /**
     * @param  JournalBuilder<PhaseTask>  $query
     * @param  list<string>  $phaseIds
     * @return list<string>
     */
    private static function readTaskIdsForPhases(JournalBuilder $query, array $phaseIds): array
    {
        $taskIds = $query->ofPhases($phaseIds)->byPhaseIdThenPosition()->pluck('task_id')->all();

        return array_map(strval(...), array_values($taskIds));
    }

    /**
     * Every task of the plan, phase by phase, in order.
     *
     * @return PhaseTaskResolver<list<string>>
     */
    protected static function scopeTaskIdsForPlan(string $planId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readTaskIdsForPlan($query, $planId));
    }

    /**
     * @param  JournalBuilder<PhaseTask>  $query
     * @return list<string>
     */
    private static function readTaskIdsForPlan(JournalBuilder $query, string $planId): array
    {
        $taskIds = $query->inPlanOrder($planId)->pluck('phase_tasks.task_id')->all();

        return self::idsOf($taskIds);
    }

    /**
     * Every task of the phase, in its order.
     *
     * @return PhaseTaskResolver<list<string>>
     */
    protected static function scopeTaskIdsForPhase(string $phaseId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readTaskIdsForPhase($query, $phaseId));
    }

    /**
     * @param  JournalBuilder<PhaseTask>  $query
     * @return list<string>
     */
    private static function readTaskIdsForPhase(JournalBuilder $query, string $phaseId): array
    {
        $taskIds = $query->ofPhase($phaseId)->inPositionOrder()->pluck('task_id')->all();

        return self::idsOf($taskIds);
    }

    /**
     * The tasks placed in these phases, by position.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<PhaseTask, PhaseTaskResolver<PhaseTask> & RecordResolver<PhaseTask>, PhaseTaskResolver<Option<PhaseTask>> & OptionResolver<PhaseTask>, PhaseTaskResolver<Collection<int, PhaseTask>> & CollectionResolver<PhaseTask>, PhaseTaskResolver<LengthAwarePaginator<int, PhaseTask>> & PaginatorResolver<PhaseTask>>
     */
    protected static function scopeForPhasesByPosition(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPhases($ids)->byPosition());
    }
}
