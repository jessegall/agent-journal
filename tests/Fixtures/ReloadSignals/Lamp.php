<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReloadSignals;

/**
 * A record that names its reload signals in a fixed list of a static method.
 */
final class Lamp
{
    /**
     * The event groups that change what the lamp shows.
     */
    public static function invalidatedBy(): array
    {
        return [
            LampEvent::class,
            RoomEvent::class,
        ];
    }
}
