<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Agents\Support;
use Illuminate\Container\Attributes\Bind;

/**
 * Sends an agent what came of a record it waits for, so it goes on.
 */
#[Bind(Support\RecordReplySender::class)]
interface RecordReplySender
{
    /**
     * Writes the words in the chat as the actor who acts now, or starts the agent with the notice while no chats are shown.
     */
    public function send(string $inboxId, RecordNotice $notice, string $body): void;
}
