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
 * @implements ResolvesRecordsContract<PhaseTask>
 *
 * @method static ScopedRecords<PhaseTask, PhaseTaskResolver<PhaseTask> & RecordResolver<PhaseTask>, PhaseTaskResolver<Option<PhaseTask>> & OptionResolver<PhaseTask>, PhaseTaskResolver<Collection<int, PhaseTask>> & CollectionResolver<PhaseTask>, PhaseTaskResolver<LengthAwarePaginator<int, PhaseTask>> & PaginatorResolver<PhaseTask>> ofTasks(list<string> $taskIds)
 * @method static ScopedRecords<PhaseTask, PhaseTaskResolver<PhaseTask> & RecordResolver<PhaseTask>, PhaseTaskResolver<Option<PhaseTask>> & OptionResolver<PhaseTask>, PhaseTaskResolver<Collection<int, PhaseTask>> & CollectionResolver<PhaseTask>, PhaseTaskResolver<LengthAwarePaginator<int, PhaseTask>> & PaginatorResolver<PhaseTask>> ofPhasesByPosition(list<string> $phaseIds)
 */
class PhaseTaskResolver extends ModelResolver implements ResolvesRecordsContract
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
    public static function phaseNumbersInPlan(string $planId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readPhaseNumbersInPlan($query, $planId));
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
     * @param  list<string>  $phaseIds
     * @return PhaseTaskResolver<array<string, list<string>>>
     */
    public static function taskIdsByPhase(array $phaseIds): self
    {
        return new self(static fn (JournalBuilder $query) => self::readTaskIdsByPhase($query, $phaseIds));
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
    public static function pageOf(string $phaseId, int $afterPosition, int $limit): self
    {
        return new self(
            static fn (JournalBuilder $query) => self::readPageOf($query, $phaseId, $afterPosition, $limit),
        );
    }

    /**
     * @param  JournalBuilder<PhaseTask>  $query
     * @return array<int, string>
     */
    private static function readPageOf(JournalBuilder $query, string $phaseId, int $afterPosition, int $limit): array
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
    public static function countInPhase(string $phaseId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readCountInPhase($query, $phaseId));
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
     * @param  list<string>  $taskIds
     * @return ScopedRecords<PhaseTask, PhaseTaskResolver<PhaseTask> & RecordResolver<PhaseTask>, PhaseTaskResolver<Option<PhaseTask>> & OptionResolver<PhaseTask>, PhaseTaskResolver<Collection<int, PhaseTask>> & CollectionResolver<PhaseTask>, PhaseTaskResolver<LengthAwarePaginator<int, PhaseTask>> & PaginatorResolver<PhaseTask>>
     */
    protected static function scopeOfTasks(array $taskIds): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofTasks($taskIds));
    }

    /**
     * The ids of the tasks these phases hold, by phase and then by place.
     *
     * @param  list<string>  $phaseIds
     * @return PhaseTaskResolver<list<string>>
     */
    public static function taskIdsOfPhases(array $phaseIds): self
    {
        return new self(static fn (JournalBuilder $query) => self::readTaskIdsOfPhases($query, $phaseIds));
    }

    /**
     * @param  JournalBuilder<PhaseTask>  $query
     * @param  list<string>  $phaseIds
     * @return list<string>
     */
    private static function readTaskIdsOfPhases(JournalBuilder $query, array $phaseIds): array
    {
        $taskIds = $query->ofPhases($phaseIds)->byPhaseIdThenPosition()->pluck('task_id')->all();

        return array_map(strval(...), array_values($taskIds));
    }

    /**
     * Every task of the plan, phase by phase, in order.
     *
     * @return PhaseTaskResolver<list<string>>
     */
    public static function taskIdsOfPlan(string $planId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readTaskIdsOfPlan($query, $planId));
    }

    /**
     * @param  JournalBuilder<PhaseTask>  $query
     * @return list<string>
     */
    private static function readTaskIdsOfPlan(JournalBuilder $query, string $planId): array
    {
        $taskIds = $query->inPlanOrder($planId)->pluck('phase_tasks.task_id')->all();

        return array_values(array_map(strval(...), $taskIds));
    }

    /**
     * Every task of the phase, in its order.
     *
     * @return PhaseTaskResolver<list<string>>
     */
    public static function taskIdsOfPhase(string $phaseId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readTaskIdsOfPhase($query, $phaseId));
    }

    /**
     * @param  JournalBuilder<PhaseTask>  $query
     * @return list<string>
     */
    private static function readTaskIdsOfPhase(JournalBuilder $query, string $phaseId): array
    {
        $taskIds = $query->ofPhase($phaseId)->inPositionOrder()->pluck('task_id')->all();

        return array_values(array_map(strval(...), $taskIds));
    }

    /**
     * The tasks placed in these phases, by position.
     *
     * @param  list<string>  $phaseIds
     * @return ScopedRecords<PhaseTask, PhaseTaskResolver<PhaseTask> & RecordResolver<PhaseTask>, PhaseTaskResolver<Option<PhaseTask>> & OptionResolver<PhaseTask>, PhaseTaskResolver<Collection<int, PhaseTask>> & CollectionResolver<PhaseTask>, PhaseTaskResolver<LengthAwarePaginator<int, PhaseTask>> & PaginatorResolver<PhaseTask>>
     */
    protected static function scopeOfPhasesByPosition(array $phaseIds): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPhases($phaseIds)->byPosition());
    }
}
