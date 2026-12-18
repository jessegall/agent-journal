<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives EngineServiceItemData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait EngineServiceItemDataBuilder
{
    /**
     * A builder of a EngineServiceItemData, one value at a time.
     */
    public static function builder(): EngineServiceItemDataBuilding
    {
        return new EngineServiceItemDataBuilding();
    }
}
