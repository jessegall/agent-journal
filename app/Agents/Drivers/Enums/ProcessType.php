<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Enums;

/**
 * How a driver's process runs: on a terminal the user can watch and type into, or on pipes for one headless turn.
 */
enum ProcessType: string
{
    case Terminal = 'terminal';
    case Pipe = 'pipe';
}
