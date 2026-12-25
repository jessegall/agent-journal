<?php

declare(strict_types=1);

namespace Domain\Rooms\Support;

use Domain\Lamps\Contracts\LampsApi;

final readonly class RoomDescriber
{
    public function __construct(private LampsApi $lamps) {}

    public function describe(string $lampId): string
    {
        return $this->lamps->colourOf($lampId);
    }
}
