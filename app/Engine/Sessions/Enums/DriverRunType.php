<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a run of an agent's driver is: one turn a worker runs, or a driver open in a terminal of the user.
 */
enum DriverRunType: string
{
    use ComparesSelf;
    case Turn = 'turn';
    case Terminal = 'terminal';
}
