<?php

declare(strict_types=1);

namespace Domain\Integrations\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ServiceSourceFormData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ServiceSourceFormDataBuilder
{
    /**
     * A builder of a ServiceSourceFormData, one value at a time.
     */
    public static function builder(): ServiceSourceFormDataBuilding
    {
        return new ServiceSourceFormDataBuilding();
    }
}
