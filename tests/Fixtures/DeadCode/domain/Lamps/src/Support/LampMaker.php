<?php

declare(strict_types=1);

namespace Domain\Lamps\Support;

use Domain\Lamps\Contracts\LampsApi;

final readonly class LampMaker
{
    public function __construct(private LampsApi $lamps) {}

    public function redLamp(): string
    {
        return $this->lamps->create('red');
    }
}
