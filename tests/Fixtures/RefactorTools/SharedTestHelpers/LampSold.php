<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SharedTestHelpers;

use Tests\Fixtures\RefactorTools\SharedTestHelpers\Support\SeedsLamps;

/**
 * A test that has the trait already, with one copy left.
 */
final class LampSold
{
    use SeedsLamps;

    public function test_a_lamp_is_sold(): string
    {
        return $this->lamp()->name;
    }

    private function lampNamed(string $name): Lamp
    {
        return new Lamp(name: $name, isOn: true);
    }
}
