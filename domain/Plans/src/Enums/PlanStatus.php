<?php

declare(strict_types=1);

namespace Domain\Plans\Enums;

use App\Engine\Domains\Concerns\EndsOnce;

/**
 * The status of a plan. Completed and Cancelled end it.
 */
enum PlanStatus: string
{
    use EndsOnce;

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
