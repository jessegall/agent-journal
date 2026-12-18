<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ProgramProbeData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ProgramProbeDataBuilder
{
    /**
     * A builder of a ProgramProbeData, one value at a time.
     */
    public static function builder(): ProgramProbeDataBuilding
    {
        return new ProgramProbeDataBuilding();
    }
}
