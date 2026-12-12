<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives ChatConversationData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait ChatConversationDataBuilder
{
    /**
     * A builder of a ChatConversationData, one value at a time.
     */
    public static function builder(): ChatConversationDataBuilding
    {
        return new ChatConversationDataBuilding();
    }
}
