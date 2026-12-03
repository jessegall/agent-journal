<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Problems\Contracts\ProblemConversation as ProblemConversationContract;
use Domain\Chat\Exceptions\ChatUnavailable;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * The Problems console's pair chats as Chat answers for them: whether the owner may open chats, and the route of a chat
 * given only when the owner is attached to it.
 */
final readonly class ProblemConversation implements ProblemConversationContract
{
    public function __construct(
        private ChatDirectory $chats,
        private UrlGenerator $urls,
    ) {}

    public function isAvailable(): bool
    {
        return $this->chats->canCreate();
    }

    /**
     * @throws ChatUnavailable
     */
    public function assertAvailable(): void
    {
        $this->chats->assertCanCreate();
    }

    /**
     * @throws ChatUnavailable
     */
    public function authorizedUrl(string $inboxId): string
    {
        $inbox = $this->chats->attached($inboxId);

        return $this->urls->route('chat.conversation', ['conversation' => $inbox->id], absolute: false);
    }
}
