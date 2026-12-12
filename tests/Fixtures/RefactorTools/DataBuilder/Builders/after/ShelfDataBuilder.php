<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DataBuilder\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ShelfData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ShelfDataBuilder
{
    /**
     * A builder of a ShelfData, one value at a time.
     */
    public static function builder(): ShelfDataBuilding
    {
        return new ShelfDataBuilding();
    }
}
