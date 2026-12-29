<?php

declare(strict_types=1);

namespace Domain\Machines\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The six types of report the connection service sends.
 */
enum ServiceReportType: string
{
    use ComparesSelf;

    case Enrolled = 'enrolled';
    case Connected = 'connected';
    case Event = 'event';
    case Twice = 'twice';
    case Gone = 'gone';
    case Alive = 'alive';
}
