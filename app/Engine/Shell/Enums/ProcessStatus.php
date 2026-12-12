<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

/**
 * Whether a process still runs, ended by itself or was stopped.
 */
enum ProcessStatus: string
{
    case Running = 'running';
    case Finished = 'finished';
    case Stopped = 'stopped';
}
