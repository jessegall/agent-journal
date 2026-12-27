<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Data\PageComponentData;

/**
 * A button another domain adds to the message field, which puts a text in the message.
 */
interface ComposerInsertion
{
    /**
     * The component that draws the button and what opens from it.
     */
    public function component(): PageComponentData;

    /**
     * What each text it put in a message is shown as, by that text, as far as the viewer may know it.
     *
     * @return array<string, string>
     */
    public function names(): array;
}
