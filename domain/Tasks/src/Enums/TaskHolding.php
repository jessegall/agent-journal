<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether somebody has a task.
 */
enum TaskHolding: string
{
    use ComparesSelf;
    case Held = 'held';
    /**
     * Whoever starts it.
     */
    case Anyone = 'anyone';
    /**
     * Nobody, as who had it is gone; a user gives it to somebody.
     */
    case Lost = 'lost';
}
