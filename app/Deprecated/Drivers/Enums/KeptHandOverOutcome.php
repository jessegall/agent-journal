<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Enums;

/**
 * Whether the driver owner took a handed-over turn or refused it.
 *
 * @deprecated
 */
enum KeptHandOverOutcome: string
{
    case Taken = 'taken';
    case Refused = 'refused';
}
