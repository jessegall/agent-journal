<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use Domain\Core\Inboxes\Contracts\MessageAddress;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Override;

/**
 * Opens a message at its place in its chat.
 */
final readonly class ChatMessageAddress implements MessageAddress
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addressOf(MessageHeader $message): string
    {
        return route('chats.show', [
            'inbox' => $message->inboxId,
            'message' => $message->id,
        ]);
    }
}
