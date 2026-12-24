<?php

declare(strict_types=1);

namespace Domain\Plugins\Contracts;

use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Plugins\Data\ReviewConsentData;

/**
 * Starts the chat with the agent that reviews a check. Without one, as with the chats or the profiles switched off, no
 * check can be reviewed.
 */
interface ReviewChatStarter
{
    /**
     * Starts a chat about the run with a new agent of the approved account, model and effort, which only reads, and gives
     * it the message.
     */
    public function start(
        string $runId,
        ReviewConsentData $consent,
        string $label,
        string $message,
    ): StartedConversationData;

    /**
     * The address of the chat.
     */
    public function addressOf(string $inboxId): string;
}
