<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether a process still runs, ended by itself or was stopped.
 */
enum ProcessStatus: string
{
    use ComparesSelf;
    case Running = 'running';
    case Finished = 'finished';
    case Stopped = 'stopped';
}
