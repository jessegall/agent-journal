<?php

declare(strict_types=1);

namespace App\Asks\Enums;

/**
 * What a supervisor start came to: its subagent was started or already starts, or no subagent can be started for it.
 */
enum SupervisorDispatchOutcome: string
{
    case Started = 'started';
    case Unavailable = 'unavailable';
}
