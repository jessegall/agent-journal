<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ListGroupData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ListGroupDataBuilder
{
    /**
     * A builder of a ListGroupData, one value at a time.
     */
    public static function builder(): ListGroupDataBuilding
    {
        return new ListGroupDataBuilding();
    }
}
