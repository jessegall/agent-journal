<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Support;

use App\Http\Contracts\RecordHolderLabel;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Models\Phase;

/**
 * The plan a task belongs to, read from the phase that holds it, labelled as the task's reader names it.
 */
final readonly class PlanOfTask implements RecordHolderLabel
{
    public function labelOf(RecordIdentity $record): string|null
    {
        $phase = Phase::query()->holdingTask($record->id)->withPlan()->first();

        if ($phase === null) {
            return null;
        }

        return "plan {$phase->plan->number}";
    }
}
