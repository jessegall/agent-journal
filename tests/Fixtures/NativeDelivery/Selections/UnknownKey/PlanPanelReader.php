<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\UnknownKey;

use App\Deprecated\Http\Sharing\OccurrenceSelection;

/**
 * The plan panel: each listed phase's tasks under its own key, phaseTasks_<phase>.
 */
final class PlanPanelReader
{
    public const string PHASE_TASKS = 'phaseTasks';

    public function __construct(private readonly OccurrenceSelection $occurrences) {}

    /**
     * @return array<string, mixed>
     */
    public function read(): array
    {
        return $this->occurrences->ofRecords(self::PHASE_TASKS, 'phaseTasks', $this->tasksOf(...));
    }

    /**
     * @param  list<string>  $phaseIds
     * @return array<string, list<string>>
     */
    private function tasksOf(array $phaseIds): array
    {
        return array_fill_keys($phaseIds, []);
    }
}
