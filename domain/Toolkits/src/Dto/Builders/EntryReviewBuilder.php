<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives EntryReview its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait EntryReviewBuilder
{
    /**
     * A builder of a EntryReview, one value at a time.
     */
    public static function builder(): EntryReviewBuilding
    {
        return new EntryReviewBuilding();
    }
}
