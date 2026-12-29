<?php

declare(strict_types=1);

namespace App\Engine\Bus;

/**
 * Decides whether a declaration can be listened to as an event group.
 */
final class EventGroup
{
    /**
     * Whether the declaration is an interface extending BusMessage.
     */
    public static function isSent(bool $isInterface, bool $extendsBusMessage): bool
    {
        return $isInterface && $extendsBusMessage;
    }
}
