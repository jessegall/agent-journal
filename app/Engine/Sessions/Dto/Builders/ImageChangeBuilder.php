<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ImageChange its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ImageChangeBuilder
{
    /**
     * A builder of a ImageChange, one value at a time.
     */
    public static function builder(): ImageChangeBuilding
    {
        return new ImageChangeBuilding();
    }
}
