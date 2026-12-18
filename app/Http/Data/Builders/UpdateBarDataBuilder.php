<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives UpdateBarData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait UpdateBarDataBuilder
{
    /**
     * A builder of a UpdateBarData, one value at a time.
     */
    public static function builder(): UpdateBarDataBuilding
    {
        return new UpdateBarDataBuilding();
    }
}
