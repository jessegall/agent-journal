<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Support;

use App\Http\Contracts\RecordHolderLabel;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Http\Resolvers\HoldingPhaseResolver;
use Domain\Plans\Models\Phase;

/**
 * The plan a task belongs to, read from the phase that holds it, labelled as the task's reader names it.
 *
 * @deprecated
 */
final readonly class PlanOfTask implements RecordHolderLabel
{
    public function labelOf(RecordIdentity $record): string|null
    {
        $phase = HoldingPhaseResolver::ofTask($record)->resolve();

        return $phase->map(static fn (Phase $holder) => "plan {$holder->plan->number}")->getOrElse(null);
    }
}
