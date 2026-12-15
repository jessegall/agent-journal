<?php

declare(strict_types=1);

namespace Domain\Plans\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives PhaseViewData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait PhaseViewDataBuilder
{
    /**
     * A builder of a PhaseViewData, one value at a time.
     */
    public static function builder(): PhaseViewDataBuilding
    {
        return new PhaseViewDataBuilding();
    }
}
