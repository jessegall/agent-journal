<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Engine\Options\Option;
use App\Engine\Records\Events\RecordSettledEvent;
use App\Engine\Records\RecordReference;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Override;

/**
 * A plan's title, brief or status changed.
 */
readonly class PlanUpdated implements PlanEvent, RecordSettledEvent
{
    public function __construct(
        public string $planId,
        public string $mainActorId,
        public PlanStatus $status,
        public PlanStatus $previousStatus,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settledRecord(): Option
    {
        $record = RecordReference::to(Plan::class, $this->planId);

        return Option::when($this->status->isEnded(), $record);
    }
}
