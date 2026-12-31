<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Enums;

/**
 * What becomes of the work of a stopped turn.
 */
enum StoppedWork: string
{
    /**
     * The work goes on later, so the agent may be started for it again.
     */
    case Paused = 'paused';

    /**
     * The agent leaves the work until it is asked for it again.
     */
    case Ended = 'ended';
}
