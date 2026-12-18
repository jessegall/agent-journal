<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives BuildWork its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait BuildWorkBuilder
{
    /**
     * A builder of a BuildWork, one value at a time.
     */
    public static function builder(): BuildWorkBuilding
    {
        return new BuildWorkBuilding();
    }
}
