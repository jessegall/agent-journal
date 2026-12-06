<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Plans\Models\PhaseTask;
use Domain\Plans\Resolvers\Generated\PhaseTaskResolverMakers;

/**
 * The PhaseTask records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PhaseTaskResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<PhaseTask>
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
        return new self(static fn (JournalBuilder $query) => self::readPageOf($query, $phaseId, $afterPosition, $limit));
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
}
