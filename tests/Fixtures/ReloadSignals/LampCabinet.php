<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReloadSignals;

/**
 * A record whose reload signals are worked out at run time.
 */
final class LampCabinet
{
    /**
     * The groups of every lamp of the cabinet, worked out when asked.
     */
    public static function invalidatedBy(): array
    {
        return array_merge(Lamp::invalidatedBy(), [CabinetEvent::class]);
    }
}
