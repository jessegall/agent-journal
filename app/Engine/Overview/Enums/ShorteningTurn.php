<?php

declare(strict_types=1);

namespace App\Engine\Overview\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * When a list becomes shorter in an overview that is too long, in this order.
 */
enum ShorteningTurn: int
{
    use ComparesSelf;

    case First = 1;
    case Second = 2;
    case Third = 3;
    case Last = 4;
}
