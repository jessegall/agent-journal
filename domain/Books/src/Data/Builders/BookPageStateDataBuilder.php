<?php

declare(strict_types=1);

namespace Domain\Books\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives BookPageStateData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait BookPageStateDataBuilder
{
    /**
     * A builder of a BookPageStateData, one value at a time.
     */
    public static function builder(): BookPageStateDataBuilding
    {
        return new BookPageStateDataBuilding();
    }
}
