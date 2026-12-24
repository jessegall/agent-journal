<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Extensions;

use Domain\Chat\ChatDomain;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Tasks\Contracts\MessageAddress;
use Domain\Core\Inboxes\Contracts\MessageHeader;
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
        return route('chats.show', [
            'inbox' => $message->inboxId,
            'message' => $message->id,
        ]);
    }
}
