<?php

declare(strict_types=1);

namespace Domain\Automation\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives AutomationIntegrationData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait AutomationIntegrationDataBuilder
{
    /**
     * A builder of a AutomationIntegrationData, one value at a time.
     */
    public static function builder(): AutomationIntegrationDataBuilding
    {
        return new AutomationIntegrationDataBuilding();
    }
}
