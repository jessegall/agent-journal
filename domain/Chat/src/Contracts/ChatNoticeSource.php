<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;

/**
 * Says what the user has to do in the terminal of a chat while its agent goes on, shown above the chat with the command
 * that opens it again.
 */
interface ChatNoticeSource
{
    /**
     * What the chat with the agent says; none while there is nothing to do.
     *
     * @param  string  $inboxId
     * @param  string  $agentActorId
     * @return Option<string>
     */
    public function noticeOf(string $inboxId, string $agentActorId): Option;
}
