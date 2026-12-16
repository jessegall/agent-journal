<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Support;

use App\Engine\Testing\Attributes\WritesRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Puts back the place of a task that was deleted while Plans was off, so Plans never recorded it.
 */
trait ForgetsTaskChanges
{
    /**
     * Keeps the deleted task in the phase, as when Plans was off while it was deleted.
     */
    #[WritesRecords('the place of a task deleted while Plans was off, which no command makes')]
    private function keepPositionOfDeletedTask(string $planId, string $phaseId, string $deletedId): void
    {
        DB::table('plan_phase_tasks')->insert([
            'id' => (string) Str::ulid(),
            'plan_id' => $planId,
            'phase_id' => $phaseId,
            'task_id' => $deletedId,
            'position' => 99,
        ]);
    }
}
