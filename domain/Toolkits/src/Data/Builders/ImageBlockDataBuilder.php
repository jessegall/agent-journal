<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ImageBlockData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ImageBlockDataBuilder
{
    /**
     * A builder of a ImageBlockData, one value at a time.
     */
    public static function builder(): ImageBlockDataBuilding
    {
        return new ImageBlockDataBuilding();
    }
}
