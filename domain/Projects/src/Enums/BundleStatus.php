<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How much of the requested branch has arrived.
 */
enum BundleStatus: string
{
    use ComparesSelf;

    case Waiting = 'waiting';
    case Checking = 'checking';
    case Ready = 'ready';
    case Refused = 'refused';
    case Published = 'published';
}
