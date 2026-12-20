<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Http\Data\PageComponentData;

/**
 * A button another domain adds to the message field, which puts a text in the message.
 */
interface ComposerInsertion
{
    /**
     * The component that draws the button and what opens from it.
     */
    public function component(): PageComponentData;
}
