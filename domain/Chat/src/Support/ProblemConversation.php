<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Problems\Contracts\ProblemConversation as ProblemConversationContract;
use App\Problems\Values\ProblemChat;
use App\Support\ActorReference;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Http\Requests\ConversationRequest;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * The Problems console's pair chats, through Chat's own directory and route: the owner may open pair chats, the
 * pair is opened the first time, and its route is given only for a chat the owner is attached to.
 */
final readonly class ProblemConversation implements ProblemConversationContract
{
    public function __construct(private ChatDirectory $chats, private UrlGenerator $urls) {}

    public function isAvailable(): bool
    {
        return $this->chats->mayCreate();
    }

    /**
     * @throws ChatUnavailable
     */
    public function assertAvailable(): void
    {
        $this->chats->assertMayCreate();
    }

    public function pairWith(ActorReference $recipient): ProblemChat
    {
        $inboxId = $this->chats->pairWith($recipient);

        return new ProblemChat($inboxId, $this->authorizedUrl($inboxId));
    }

    /**
     * @throws ChatUnavailable
     */
    public function authorizedUrl(string $inboxId): string
    {
        $inbox = $this->chats->attached($inboxId);

        return $this->urls->route('home', ConversationRequest::queryForInbox($inbox->id), false);
    }
}
