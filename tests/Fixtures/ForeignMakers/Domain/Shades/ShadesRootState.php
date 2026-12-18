<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMakers\Domain\Shades;

use App\Engine\States\ActorState;
use Tests\Fixtures\ForeignMakers\Domain\Lamps\Data\LightLampData;

/**
 * A state of the shades domain, which makes the lamps domain's Data for a command it yields.
 */
final class ShadesRootState extends ActorState
{
    /**
     * The values of the lamp the state has lit.
     */
    public function lampData(): LightLampData
    {
        return LightLampData::from(5);
    }
}
