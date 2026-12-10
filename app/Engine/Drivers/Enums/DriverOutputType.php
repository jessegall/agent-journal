<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

/**
 * What a piece of a program's output is.
 */
enum DriverOutputType: string
{
    case Text = 'text';
    case TurnCompleted = 'turn_completed';
    case TurnFailed = 'turn_failed';
}
