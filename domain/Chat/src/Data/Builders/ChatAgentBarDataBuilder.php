<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ChatAgentBarData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ChatAgentBarDataBuilder
{
    /**
     * A builder of a ChatAgentBarData, one value at a time.
     */
    public static function builder(): ChatAgentBarDataBuilding
    {
        return new ChatAgentBarDataBuilding();
    }
}
