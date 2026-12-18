<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMakers\Domain\Shades;

use Tests\Fixtures\ForeignMakers\Domain\Lamps\Data\LightLampData;

/**
 * The resolver of a shades page's prop that the lamps domain's component draws, in the shape the lamps domain offers.
 */
final readonly class LampPanelResolver
{
    /**
     * The values the lamps component shows.
     */
    public function resolve(): LightLampData
    {
        return LightLampData::from(1);
    }
}
