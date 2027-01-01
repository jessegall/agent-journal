<?php

declare(strict_types=1);

namespace Domain\Demos\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Who asks a demo to start: a manager, or a visit of a reader.
 */
enum DemoStartCause: string
{
    use ComparesSelf;

    case Manager = 'manager';
    case Visit = 'visit';
}
