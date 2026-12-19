<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMakers\Domain\Shades;

use Tests\Fixtures\ForeignMakers\Domain\Lamps\Contracts\LampSource;
use Tests\Fixtures\ForeignMakers\Domain\Lamps\Data\LightLampData;
use Override;

/**
 * Lights a lamp under a shade.
 */
final readonly class ShadeLampSource implements LampSource
{
    #[Override]
    public function light(): LightLampData
    {
        return new LightLampData(1);
    }
}
