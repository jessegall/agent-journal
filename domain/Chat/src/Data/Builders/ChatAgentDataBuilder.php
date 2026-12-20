<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ChatAgentData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ChatAgentDataBuilder
{
    /**
     * A builder of a ChatAgentData, one value at a time.
     */
    public static function builder(): ChatAgentDataBuilding
    {
        return new ChatAgentDataBuilding();
    }
}
