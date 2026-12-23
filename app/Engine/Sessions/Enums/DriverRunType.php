<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a run of an agent's driver is: one turn a worker runs, a driver open in a terminal of the user, or the work of a
 * subagent such a driver started itself, whose calls come in through the run of that driver.
 */
enum DriverRunType: string
{
    use ComparesSelf;
    case Turn = 'turn';
    case Terminal = 'terminal';
    case Observed = 'observed';
}
