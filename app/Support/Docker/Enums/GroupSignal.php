<?php

declare(strict_types=1);

namespace App\Support\Docker\Enums;

/**
 * A signal sent to a whole process group in a container: terminate asks it to end, kill ends it at once.
 */
enum GroupSignal: string
{
    case Terminate = 'TERM';
    case Kill = 'KILL';
}
