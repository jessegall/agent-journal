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

    /**
     * The stored values of every lifecycle whose generation runs.
     *
     * @return list<string>
     */
    public static function runningValues(): array
    {
        $running = array_filter(self::cases(), static fn (self $lifecycle) => $lifecycle->isRunning());

        $values = array_column($running, 'value');

        return array_values($values);
    }

    public function isRunning(): bool
    {
        return $this !== self::Stopped;
    }
}
