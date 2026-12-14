<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the segment wrapper reports about a segment: that it started, or that it stopped.
 */
enum ShellSegmentSignal: string
{
    use ComparesSelf;
    case Started = 'started';
    case Stopped = 'stopped';
}
