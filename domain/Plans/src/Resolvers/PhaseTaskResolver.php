<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Plans\Models\PhaseTask;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PhaseTask records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PhaseTask>
 *
 * @method PhaseTaskResolver one(string $id)
 * @method PhaseTaskResolver option(string $id)
 * @method PhaseTaskResolver collection(string ...$ids)
 * @method PhaseTaskResolver paginator(RecordPage $page, string ...$ids)
 * @method PhaseTaskResolver taskIdsByPhase(list $ids)
 * @method PhaseTaskResolver pageFor(string $phaseId, int $afterPosition, int $limit)
 * @method ScopedRecordSelection forTasks(list $ids)
 * @method PhaseTaskResolver taskIdsForPhases(list $ids)
 * @method ScopedRecordSelection forPhasesByPosition(list $ids)
 */
class PhaseTaskResolver extends ModelResolver
{
    /**
     * @return class-string<PhaseTask>
     */
    public static function modelClass(): string
    {
        return PhaseTask::class;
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
     * The placements of these tasks in any phase.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<PhaseTask>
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
     * The tasks placed in these phases, by position.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<PhaseTask>
     */
    protected static function scopeForPhasesByPosition(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofPhases($ids)->byPosition());
    }
}
