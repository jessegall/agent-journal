<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Access\Contracts\CurrentAuthorizer;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Inboxes\Contracts\ProblemHandoff;
use App\Inboxes\Models\Inbox;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Resolvers\ChatResolver;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * The problems console's pair chats as Chat answers for them: whether the owner may open chats, and the route of a chat
 * given only when the owner is attached to it.
 */
final readonly class ChatProblemHandoff implements ProblemHandoff
{
    public function __construct(
        private CurrentActor $actors,
        private CurrentAuthorizer $authorizer,
        private UrlGenerator $urls,
    ) {}

    public function isAvailable(): bool
    {
        return $this->authorizer->isAuthorizedForModel(Inbox::class, AccessType::Create);
    }

    /**
     * @throws ChatUnavailable
     */
    public function assertAvailable(): void
    {
        if (! $this->isAvailable()) {
            throw ChatUnavailable::none();
        }
    }

    /**
     * @throws ChatUnavailable
     */
    public function authorizedUrl(string $inboxId): string
    {
        $chat = ChatResolver::one($inboxId)->resolve();
        $chat->assertAttached($this->actors->actor());

        return $this->urls->route('chat.show', ['chat' => $chat->id], absolute: false);
    }
}
