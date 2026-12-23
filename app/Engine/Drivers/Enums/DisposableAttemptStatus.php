<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

/**
 * How far one try for the answer of a disposable agent is. One that only started may have been paid for, so its
 * question is not asked again.
 */
enum DisposableAttemptStatus: string
{
    case Started = 'started';
    case Answered = 'answered';
    case Unusable = 'unusable';
}
