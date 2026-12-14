<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why a program ended.
 */
enum DriverExitReason: string
{
    use ComparesSelf;
    case Finished = 'finished';
    case Stopped = 'stopped';
    case Lost = 'lost';
}
