<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SharedTestHelpers;

/**
 * A test whose lamp is off, which is no copy.
 */
final class LampBroken
{
    public function test_a_broken_lamp_stays_off(): string
    {
        return $this->lamp()->name;
    }

    private function lamp(): Lamp
    {
        return new Lamp(name: 'Desk lamp', isOn: false);
    }
}
