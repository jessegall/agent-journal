<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Enums;

/**
 * Where a session's kept driver stands: starting its provider, ready for a turn, running one, told to stop while its
 * container is not yet confirmed gone, or stopped.
 *
 * @deprecated
 */
enum DriverLifecycle: string
{
    case Starting = 'starting';
    case Ready = 'ready';
    case Busy = 'busy';
    case Stopping = 'stopping';
    case Stopped = 'stopped';

    /**
     * The stored values of every lifecycle whose generation runs.
     *
     * @return list<string>
     */
    public static function runningValues(): array
    {
        $running = array_filter(self::cases(), static fn (self $lifecycle) => $lifecycle->isRunning());

        return array_column($running, 'value');
    }

    public function isRunning(): bool
    {
        return $this !== self::Stopping && $this !== self::Stopped;
    }
}
