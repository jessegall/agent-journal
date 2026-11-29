<?php

declare(strict_types=1);

namespace App\Events\Agents;

use App\Contracts\Events\Event;

/**
 * A new conversation from the dialog that starts a new agent was made and its agent started; its first message goes out once that commits,
 * as a message numbers itself in a transaction of its own.
 */
final readonly class NewConversationOpened implements Event
{
    public function __construct(
        public string $agentId,
        public string $inboxId,
        public string $firstMessage,
    ) {}
}
