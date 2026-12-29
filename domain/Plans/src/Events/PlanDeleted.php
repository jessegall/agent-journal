<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Plans\Models\Plan;
use Override;

/**
 * A plan was deleted with its phases.
 */
final readonly class PlanDeleted implements PlanEvent, RecordDeletedEvent
{
    public function __construct(public string $planId, public int $number, public string $mainActorId) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(Plan::class, $this->planId);
    }
}
