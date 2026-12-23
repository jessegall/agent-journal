<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ImagePageData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ImagePageDataBuilder
{
    /**
     * A builder of a ImagePageData, one value at a time.
     */
    public static function builder(): ImagePageDataBuilding
    {
        return new ImagePageDataBuilding();
    }
}
