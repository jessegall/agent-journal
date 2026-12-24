<?php

declare(strict_types=1);

namespace App\Http\Data\Health\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives HealthMeasurePanelData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait HealthMeasurePanelDataBuilder
{
    /**
     * A builder of a HealthMeasurePanelData, one value at a time.
     */
    public static function builder(): HealthMeasurePanelDataBuilding
    {
        return new HealthMeasurePanelDataBuilding();
    }
}
