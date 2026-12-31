<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Enums;

/**
 * How a compaction came to its end.
 */
enum CompactionEnd: string
{
    case Finished = 'finished';

    /**
     * The turn was stopped first.
     */
    case Stopped = 'stopped';

    /**
     * The driver ended first.
     */
    case Died = 'died';
}
