<?php

declare(strict_types=1);

namespace Domain\Books\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives BookFactsData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait BookFactsDataBuilder
{
    /**
     * A builder of a BookFactsData, one value at a time.
     */
    public static function builder(): BookFactsDataBuilding
    {
        return new BookFactsDataBuilding();
    }
}
