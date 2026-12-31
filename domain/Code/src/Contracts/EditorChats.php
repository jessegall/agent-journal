<?php

declare(strict_types=1);

namespace Domain\Code\Contracts;

use App\Engine\Options\Option;
use Domain\Code\Data\CodeChatData;

/**
 * The chats an editor can send to, which the domain that shows chats offers.
 */
interface EditorChats
{
    /**
     * The chat with the id as the editor names it; none when the viewer may not see it or it is gone.
     *
     * @param  string  $inboxId
     * @return Option<CodeChatData>
     */
    public function chatOf(string $inboxId): Option;

    /**
     * The address of the page that starts a new chat.
     */
    public function newChatHref(): string;
}
