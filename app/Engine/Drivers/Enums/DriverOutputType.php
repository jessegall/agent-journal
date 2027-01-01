<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a piece of a driver's output is.
 */
enum DriverOutputType: string
{
    use ComparesSelf;
    case Text = 'text';
    case TurnCompleted = 'turn_completed';
    case TurnFailed = 'turn_failed';
    case SignInRefused = 'sign_in_refused';
}
