<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMakers\Domain\Lamps\Contracts;

use Tests\Fixtures\ForeignMakers\Domain\Lamps\Data\LightLampData;

/**
 * What another domain gives to light a lamp with.
 */
interface LampSource
{
    /**
     * How the lamp is lit.
     */
    public function light(): LightLampData;
}
