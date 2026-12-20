<?php

declare(strict_types=1);

namespace Domain\Integrations\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ServiceReviewFormData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ServiceReviewFormDataBuilder
{
    /**
     * A builder of a ServiceReviewFormData, one value at a time.
     */
    public static function builder(): ServiceReviewFormDataBuilding
    {
        return new ServiceReviewFormDataBuilding();
    }
}
