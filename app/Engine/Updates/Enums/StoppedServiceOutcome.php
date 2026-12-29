<?php

declare(strict_types=1);

namespace App\Engine\Updates\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What became of a service that stopped on its own.
 */
enum StoppedServiceOutcome: string
{
    use ComparesSelf;
    case Down = 'down';
    case GaveUp = 'gave-up';
    case Back = 'back';
}
