<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ListFrameData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ListFrameDataBuilder
{
    /**
     * A builder of a ListFrameData, one value at a time.
     */
    public static function builder(): ListFrameDataBuilding
    {
        return new ListFrameDataBuilding();
    }
}
