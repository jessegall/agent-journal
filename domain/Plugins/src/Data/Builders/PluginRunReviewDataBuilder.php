<?php

declare(strict_types=1);

namespace Domain\Plugins\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives PluginRunReviewData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait PluginRunReviewDataBuilder
{
    /**
     * A builder of a PluginRunReviewData, one value at a time.
     */
    public static function builder(): PluginRunReviewDataBuilding
    {
        return new PluginRunReviewDataBuilding();
    }
}
