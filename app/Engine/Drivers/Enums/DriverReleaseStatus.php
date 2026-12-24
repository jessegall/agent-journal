<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far a release of a driver is that the journal found by itself.
 */
enum DriverReleaseStatus: string
{
    use ComparesSelf;

    case Found = 'found';
    case Current = 'current';
    case Replaced = 'replaced';
    case Refused = 'refused';
}
