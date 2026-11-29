<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Contracts\CommandBus;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Problems\Contracts\ProblemConversation as ProblemConversationContract;
use App\Problems\Values\ProblemHandoffConversation;
use App\Support\ActorReference;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Http\Requests\ConversationRequest;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * The Problems console's pair chats, through Core's one open command and Chat's own route: the owner may open chats,
 * the pair is opened the first time, and its route is given only for a chat the owner is attached to.
 */
final readonly class ProblemConversation implements ProblemConversationContract
{
    public function __construct(
        private ChatDirectory $chats,
        private UrlGenerator $urls,
        private CurrentActor $actors,
        private CommandBus $commands,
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

    public function pairWith(ActorReference $recipient): ProblemHandoffConversation
    {
        $inboxId = $this->commands->run(new OpenInboxCommand([$this->actors->actor(), $recipient]));

        return new ProblemHandoffConversation($inboxId, $this->authorizedUrl($inboxId));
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
