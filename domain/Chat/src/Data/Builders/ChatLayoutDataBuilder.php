<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ChatLayoutData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ChatLayoutDataBuilder
{
    /**
     * A builder of a ChatLayoutData, one value at a time.
     */
    public static function builder(): ChatLayoutDataBuilding
    {
        return new ChatLayoutDataBuilding();
    }
}
