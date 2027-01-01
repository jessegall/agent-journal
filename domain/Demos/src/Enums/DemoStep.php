<?php

declare(strict_types=1);

namespace Domain\Demos\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a starting demo does right now; waiting when it does not start.
 */
enum DemoStep: string
{
    use ComparesSelf;

    case Waiting = 'waiting';
    case Starting = 'starting';
    case Checking = 'checking';
}
