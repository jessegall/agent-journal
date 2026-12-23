<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far one try for the answer of a disposable agent is. One that only started may have been paid for, so its
 * question is not asked again.
 */
enum DisposableAttemptStatus: string
{
    use ComparesSelf;

    case Started = 'started';
    case Answered = 'answered';
    case Unusable = 'unusable';
}
