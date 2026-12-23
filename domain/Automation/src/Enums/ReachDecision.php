<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

/** The human decision on the current definition's reach. */
enum ReachDecision: string
{
    case None = 'none';
    case Pending = 'pending';
    case Approved = 'approved';
    case Declined = 'declined';

    /** Whether work may start under this decision. */
    public function permitsWork(): bool
    {
        return $this === self::None || $this === self::Approved;
    }
}
