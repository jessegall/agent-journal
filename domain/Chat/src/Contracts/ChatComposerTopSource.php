<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use Domain\Chat\Data\ChatComposerTopData;

/**
 * Draws rows of its own above the message box of a chat.
 */
interface ChatComposerTopSource
{
    /**
     * What stands above the message box of the chat; none while there is nothing to show.
     *
     * @param  string  $inboxId
     * @return Option<ChatComposerTopData>
     */
    public function topOf(string $inboxId): Option;

    /**
     * Why a message of a sender who has not seen all that stands above the box may not go; none once they have.
     *
     * @param  string  $inboxId
     * @param  list<string>  $seen  what the rows the sender saw showed
     * @return Option<string>
     */
    public function refusalFor(string $inboxId, array $seen): Option;

    /**
     * The event groups, each placed in the inbox of the chat, after which the rows are read again.
     *
     * @return list<class-string>
     */
    public function events(): array;
}
