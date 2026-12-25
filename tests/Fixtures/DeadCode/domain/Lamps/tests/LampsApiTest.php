<?php

declare(strict_types=1);

namespace Domain\Lamps\Tests;

use Domain\Lamps\Contracts\LampsApi;

final readonly class LampsApiTest
{
    public function __construct(private LampsApi $lamps) {}

    public function test_a_lamp_is_made(): void
    {
        $this->lamps->create('red');
    }
}
