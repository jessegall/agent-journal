<?php

declare(strict_types=1);

namespace Domain\Profiles\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives AddressRequestData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait AddressRequestDataBuilder
{
    /**
     * A builder of a AddressRequestData, one value at a time.
     */
    public static function builder(): AddressRequestDataBuilding
    {
        return new AddressRequestDataBuilding();
    }
}
