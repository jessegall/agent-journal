<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Support;

use App\Http\Contracts\RecordHolderLabel;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;

/**
 * The plan a task belongs to, read from the phase that holds it, labelled as the task's reader names it.
 */
final readonly class PlanOfTask implements RecordHolderLabel
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private PhaseResolver $phase,

    ) {}

    public function labelOf(RecordIdentity $record): string|null
    {
        $phase = $this->phase->holdingTask($record->id)->optional()->resolve();

        return $phase->map(static fn (Phase $holder) => "plan {$holder->plan->number}")->getOrElse(null);
    }
}
