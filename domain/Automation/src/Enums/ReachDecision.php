<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The human decision on the current definition's reach.
 */
enum ReachDecision: string
{
    use ComparesSelf;
    case None = 'none';
    case Pending = 'pending';
    case Approved = 'approved';
    case Declined = 'declined';

    /**
     * Whether work may start under this decision.
     */
    public function permitsWork(): bool
    {
        return $this === self::None || $this === self::Approved;
    }
}
