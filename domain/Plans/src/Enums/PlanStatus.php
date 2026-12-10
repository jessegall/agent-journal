<?php

declare(strict_types=1);

namespace Domain\Plans\Enums;

/**
 * Where a plan stands. Completed and Cancelled end it.
 */
enum PlanStatus: string
{
    case Draft = 'draft';
    case Started = 'started';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Whether the status is one a plan ends in.
     */
    public function isEnded(): bool
    {
        return $this === self::Completed || $this === self::Cancelled;
    }
}
