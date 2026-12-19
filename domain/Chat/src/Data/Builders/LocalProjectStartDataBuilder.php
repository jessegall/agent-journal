<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives LocalProjectStartData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait LocalProjectStartDataBuilder
{
    /**
     * A builder of a LocalProjectStartData, one value at a time.
     */
    public static function builder(): LocalProjectStartDataBuilding
    {
        return new LocalProjectStartDataBuilding();
    }
}
