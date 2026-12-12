<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives AddAccountDialogData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait AddAccountDialogDataBuilder
{
    /**
     * A builder of a AddAccountDialogData, one value at a time.
     */
    public static function builder(): AddAccountDialogDataBuilding
    {
        return new AddAccountDialogDataBuilding();
    }
}
