<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives StartSelection its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait StartSelectionBuilder
{
    /**
     * A builder of a StartSelection, one value at a time.
     */
    public static function builder(): StartSelectionBuilding
    {
        return new StartSelectionBuilding();
    }
}
