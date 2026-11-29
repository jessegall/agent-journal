<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Contracts\Events\Listener;
use App\Events\Agents\FirstMessageRetried;

/**
 * Once a retry of a new conversation's failed first message commits, sends it again under its first attempt's key part.
 */
final readonly class ResendNewConversationFirstMessage implements Listener
{
    public function __construct(private SendNewConversationFirstMessage $first) {}

    public function handle(FirstMessageRetried $event): void
    {
        $this->first->deliver($event->agentId, $event->inboxId, $event->firstMessage);
    }
}
