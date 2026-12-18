<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\LooseValues;

/**
 * Dims a lamp, with its values by place and by name.
 */
final readonly class LampDimmer
{
    public function dim(Lamp $lamp, LampData $data): void
    {
        $lamp->dim($data, 10);

        $lamp->dim(lowestPercent: 10, data: $data);
    }
}
