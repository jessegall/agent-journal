<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

/**
 * How far a release of a driver is that the journal found by itself.
 */
enum DriverReleaseStatus: string
{
    case Found = 'found';
    case Current = 'current';
    case Replaced = 'replaced';
    case Refused = 'refused';
}
