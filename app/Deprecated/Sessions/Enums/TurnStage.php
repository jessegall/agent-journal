<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Enums;

/**
 * A moment of a turn's start the driver reports through a hook, kept so a turn's start can be measured stage by stage.
 *
 * @deprecated
 */
enum TurnStage: string
{
    case DriverReady = 'driver ready';
    case ReplyDelivered = 'reply delivered';
    case ReplyUnrouted = 'reply unrouted';

    /**
     * The turn's column that keeps the moment of this stage.
     */
    public function column(): string
    {
        return match ($this) {
            self::DriverReady => 'driver_ready_at',
            self::ReplyDelivered => 'reply_delivered_at',
            self::ReplyUnrouted => 'reply_unrouted_at',
        };
    }
}
