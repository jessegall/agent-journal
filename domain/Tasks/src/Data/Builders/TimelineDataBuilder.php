<?php

declare(strict_types=1);

namespace Domain\Tasks\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives TimelineData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait TimelineDataBuilder
{
    /**
     * A builder of a TimelineData, one value at a time.
     */
    public static function builder(): TimelineDataBuilding
    {
        return new TimelineDataBuilding();
    }
}
