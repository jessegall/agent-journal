<?php

declare(strict_types=1);

namespace Domain\Terminals\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives TerminalAgentStartData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait TerminalAgentStartDataBuilder
{
    /**
     * A builder of a TerminalAgentStartData, one value at a time.
     */
    public static function builder(): TerminalAgentStartDataBuilding
    {
        return new TerminalAgentStartDataBuilding();
    }
}
