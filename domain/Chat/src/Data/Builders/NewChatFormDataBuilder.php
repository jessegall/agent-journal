<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Builders;

use App\Engine\Attributes\Generated;

/**
 * Gives NewChatFormData its builder; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
trait NewChatFormDataBuilder
{
    /**
     * A builder of a NewChatFormData, one value at a time.
     */
    public static function builder(): NewChatFormDataBuilding
    {
        return new NewChatFormDataBuilding();
    }
}
