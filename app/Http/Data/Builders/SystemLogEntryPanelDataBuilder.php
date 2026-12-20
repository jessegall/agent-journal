<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives SystemLogEntryPanelData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait SystemLogEntryPanelDataBuilder
{
    /**
     * A builder of a SystemLogEntryPanelData, one value at a time.
     */
    public static function builder(): SystemLogEntryPanelDataBuilding
    {
        return new SystemLogEntryPanelDataBuilding();
    }
}
