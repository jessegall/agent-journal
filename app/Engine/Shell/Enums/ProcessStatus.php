<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

/**
 * Whether a process still runs or has finished.
 */
enum ProcessStatus: string
{
    case Running = 'running';
    case Finished = 'finished';
}
