<?php

declare(strict_types=1);

namespace App\Engine\Docker\Enums;

/**
 * A signal sent to a whole process group in a container: terminate asks it to end, kill ends it at once.
 *
 * @deprecated
 */
enum GroupSignal: string
{
    case Terminate = 'TERM';
    case Kill = 'KILL';
}
