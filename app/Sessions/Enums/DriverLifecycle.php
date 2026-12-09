<?php

declare(strict_types=1);

namespace App\Sessions\Enums;

/**
 * Where a session's kept driver stands: starting its provider, ready for a turn, running one, or stopped.
 */
enum DriverLifecycle: string
{
    case Starting = 'starting';
    case Ready = 'ready';
    case Busy = 'busy';
    case Stopped = 'stopped';

    public function isRunning(): bool
    {
        return $this !== self::Stopped;
    }
}
