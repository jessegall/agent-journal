<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Which of the times that passed while the journal could not run them still run.
 */
enum MissedTimes: string
{
    use ComparesSelf;

    case OnlyLast = 'only-last';
    case EveryOne = 'every-one';
}
