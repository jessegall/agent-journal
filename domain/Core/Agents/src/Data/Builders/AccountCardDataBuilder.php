<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives AccountCardData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait AccountCardDataBuilder
{
    /**
     * A builder of a AccountCardData, one value at a time.
     */
    public static function builder(): AccountCardDataBuilding
    {
        return new AccountCardDataBuilding();
    }
}
