<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How long a run keeps its agent busy: while a turn of it works, or as long as its terminal is open.
 */
enum BusyPeriod
{
    use ComparesSelf;

    case Turn;
    case Terminal;

    /**
     * Why the agent is busy, in words for the user.
     */
    public function notice(): string
    {
        return match ($this) {
            self::Turn => __('core.drivers.busy_working'),
            self::Terminal => __('core.drivers.busy_terminal_open'),
        };
    }
}
