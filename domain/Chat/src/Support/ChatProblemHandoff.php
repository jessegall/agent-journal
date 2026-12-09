<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Inboxes\Contracts\ProblemHandoff;
use App\Inboxes\Models\Inbox;
use Domain\Chat\Dtos\Support\AttachedChatSelection;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Http\Support\AttachedChatResolver;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * The problems console's pair chats as Chat answers for them: whether the owner may open chats, and the route of a chat
 * given only when the owner is attached to it.
 */
final readonly class ChatProblemHandoff implements ProblemHandoff
{
    public function __construct(
        private CurrentActor $actors,
        private Gate $gate,
        private UrlGenerator $urls,
    ) {}

    public function isAvailable(): bool
    {
        return $this->gate->allows(AccessType::Create->ability(), Inbox::class);
    }

    public function assertAvailable(): void
    {
        if (! $this->isAvailable()) {
            throw ChatUnavailable::none();
        }
    }

    public function authorizedUrl(string $inboxId): string
    {
        $selection = new AttachedChatSelection($this->actors->actor(), $inboxId);
        $chat = AttachedChatResolver::of($selection)->resolve();

        return $this->urlOf($chat->id);
    }

    public function urlOf(string $inboxId): string
    {
        return $this->urls->route('chat.show', ['chat' => $inboxId], absolute: false);
    }
}
