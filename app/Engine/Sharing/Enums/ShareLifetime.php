<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How long a public link of a shared record opens, in days.
 */
enum ShareLifetime: int
{
    use ComparesSelf;

    case Never = 0;
    case Day = 1;
    case Week = 7;
    case Month = 30;
    case Quarter = 90;
}
