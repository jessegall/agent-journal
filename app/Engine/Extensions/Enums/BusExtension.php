<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether a declared interface extends BusMessage, as far as its parents can be read.
 */
enum BusExtension
{
    use ComparesSelf;

    case Extends;
    case DoesNot;
    case Unknown;
}
