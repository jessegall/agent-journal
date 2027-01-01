<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Extensions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Tasks\Contracts\MessageAddress;
use Override;

/**
 * Opens a message at its place in its chat.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatMessageAddress implements MessageAddress
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addressOf(MessageHeader $message): string
    {
        return route('chats.messages.show', [
            'inbox' => $message->inboxId,
            'message' => $message->id,
        ]);
    }
}
