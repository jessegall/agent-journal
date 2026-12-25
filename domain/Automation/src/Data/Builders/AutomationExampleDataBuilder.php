<?php

declare(strict_types=1);

namespace Domain\Automation\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives AutomationExampleData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait AutomationExampleDataBuilder
{
    /**
     * A builder of a AutomationExampleData, one value at a time.
     */
    public static function builder(): AutomationExampleDataBuilding
    {
        return new AutomationExampleDataBuilding();
    }
}
