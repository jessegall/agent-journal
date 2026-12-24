<?php

declare(strict_types=1);

namespace Domain\Plugins\Contracts;

use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Plugins\Data\ReviewConsentData;
use Domain\Plugins\Models\PluginCheckRun;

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
        PluginCheckRun $run,
        ReviewConsentData $consent,
        string $label,
        string $message,
    ): StartedConversationData;
}
