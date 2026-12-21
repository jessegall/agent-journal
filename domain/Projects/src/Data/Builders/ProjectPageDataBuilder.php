<?php

declare(strict_types=1);

namespace Domain\Projects\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ProjectPageData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ProjectPageDataBuilder
{
    /**
     * A builder of a ProjectPageData, one value at a time.
     */
    public static function builder(): ProjectPageDataBuilding
    {
        return new ProjectPageDataBuilding();
    }
}
