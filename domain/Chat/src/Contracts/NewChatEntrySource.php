<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use Domain\Chat\Data\NewChatEntryData;

/**
 * Gives other ways to start a chat, such as with someone elsewhere. They stand under the message box of a new chat.
 */
interface NewChatEntrySource
{
    /**
     * The ways, in the order they are shown.
     *
     * @return list<NewChatEntryData>
     */
    public function entries(): array;
}
