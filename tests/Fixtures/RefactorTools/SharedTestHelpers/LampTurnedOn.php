<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SharedTestHelpers;

/**
 * A test with a copy of both methods of the trait, one with its name in a constant.
 */
final class LampTurnedOn
{
    private const string SAMPLE_DESK_LAMP = 'Desk lamp';

    private const string ROOM = 'Kitchen';

    public function test_a_lamp_turns_on(): string
    {
        return self::ROOM.$this->lamp()->name;
    }

    private function lamp(): Lamp
    {
        return $this->lampNamed(self::SAMPLE_DESK_LAMP);
    }

    private function lampNamed(string $name): Lamp
    {
        return new Lamp(
            name: $name,
            isOn: true,
        );
    }
}
