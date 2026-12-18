<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ServicesLabelsData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ServicesLabelsDataBuilder
{
    /**
     * A builder of a ServicesLabelsData, one value at a time.
     */
    public static function builder(): ServicesLabelsDataBuilding
    {
        return new ServicesLabelsDataBuilding();
    }
}
