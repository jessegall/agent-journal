<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

/**
 * Why a program ended.
 */
enum DriverExitReason: string
{
    case Finished = 'finished';
    case Stopped = 'stopped';
    case Lost = 'lost';
}
