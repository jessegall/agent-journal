<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use Domain\Chat\Data\ChatConnectionData;

/**
 * Says with which other place a chat is shared and how the line to it is.
 */
interface ChatConnectionSource
{
    /**
     * The other place and the line to it; none for a chat that stands only here.
     *
     * @param  string  $inboxId
     * @return Option<ChatConnectionData>
     */
    public function connectionOf(string $inboxId): Option;

    /**
     * The event groups, each placed in the inbox of the chat, after which its connection is read again; none for a chat
     * that stands only here.
     *
     * @param  string  $inboxId
     * @return list<class-string>
     */
    public function eventsOf(string $inboxId): array;
}
