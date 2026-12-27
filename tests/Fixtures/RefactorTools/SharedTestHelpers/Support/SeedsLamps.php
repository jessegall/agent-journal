<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SharedTestHelpers\Support;

use Tests\Fixtures\RefactorTools\SharedTestHelpers\Lamp;

/**
 * Seeds the lamps of the tests.
 */
trait SeedsLamps
{
    /**
     * A lamp that is on.
     */
    private function lamp(): Lamp
    {
        return $this->lampNamed('Desk lamp');
    }

    /**
     * A lamp of the name.
     */
    private function lampNamed(string $name): Lamp
    {
        return new Lamp(name: $name, isOn: true);
    }
}
