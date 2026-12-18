<?php

declare(strict_types=1);

namespace Domain\Profiles\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ImageData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ImageDataBuilder
{
    /**
     * A builder of a ImageData, one value at a time.
     */
    public static function builder(): ImageDataBuilding
    {
        return new ImageDataBuilding();
    }
}
