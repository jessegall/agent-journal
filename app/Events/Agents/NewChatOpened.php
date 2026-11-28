<?php

declare(strict_types=1);

namespace App\Events\Agents;

use App\Contracts\Events\Event;

/**
 * A new chat from the New chat dialog was made and its agent started; its first message goes out once that commits,
 * as a message numbers itself in a transaction of its own.
 */
final readonly class NewChatOpened implements Event
{
    public function __construct(
        public string $agentId,
        public string $inboxId,
        public string $firstMessage,
    ) {}
}
