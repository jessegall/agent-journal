<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a run of an agent's program is: one turn a worker runs, or a program open in a terminal of the user.
 */
enum DriverRunType: string
{
    use ComparesSelf;
    case Turn = 'turn';
    case Terminal = 'terminal';
}
