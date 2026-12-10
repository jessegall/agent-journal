<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Inboxes\Contracts\ProblemHandoff;
use Domain\Chat\Dtos\Support\AttachedChatSelection;
use Domain\Chat\Http\Support\AttachedChatResolver;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * The problems console's pair chats as Chat answers for them: and the route of a chat
 * given only when the owner is attached to it.
 *
 * @deprecated
 */
final readonly class ChatProblemHandoff implements ProblemHandoff
{
    public function __construct(
        private CurrentActor $actors,
        private UrlGenerator $urls,
    ) {}

    public function isAvailable(): bool
    {
        return true;
    }

    public function assertAvailable(): void {}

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
