<?php

declare(strict_types=1);

namespace Domain\Terminals\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives TerminalSubagentStartData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait TerminalSubagentStartDataBuilder
{
    /**
     * A builder of a TerminalSubagentStartData, one value at a time.
     */
    public static function builder(): TerminalSubagentStartDataBuilding
    {
        return new TerminalSubagentStartDataBuilding();
    }
}
