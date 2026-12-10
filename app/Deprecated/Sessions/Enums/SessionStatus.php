<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Enums;

/**
 * Where a started session stands: active until it is stopped or its agent retires, then ended.
 *
 * @deprecated
 */
enum SessionStatus: string
{
    case Active = 'active';
    case Ended = 'ended';

    /**
     * The statuses of a session that is still running.
     *
     * @return list<self>
     */
    public static function running(): array
    {
        $running = array_filter(self::cases(), fn (self $status) => $status->isRunning());

        return array_values($running);
    }

    /**
     * Whether the session may still act.
     */
    public function isRunning(): bool
    {
        return $this === self::Active;
    }
}
