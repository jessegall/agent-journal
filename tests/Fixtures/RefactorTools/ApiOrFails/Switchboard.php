<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiOrFails;

/**
 * Switches the lamp of a room: a read refused only as missing is found; one refused in its own words is left.
 */
final readonly class Switchboard
{
    public function __construct(private LampsApi $lamps) {}

    public function lampOf(Room $room): Lamp
    {
        return $this->lamps->forRoom($room)->getOrThrow(SwitchRefused::noLamp());
    }

    public function busyLampOf(Room $room): Lamp
    {
        return $this->lamps->forRoom($room)->getOrThrow(SwitchRefused::busy());
    }
}
