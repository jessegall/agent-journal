<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

/**
 * How long the agent waits on an admitted operation: in the foreground until it ends, or until the foreground
 * deadline, after which the run goes on with its numbered output. Only a one-shot check or build is timed.
 *
 * @deprecated
 */
enum WaitPolicy: string
{
    case Foreground = 'foreground';
    case Timed = 'timed';
}
