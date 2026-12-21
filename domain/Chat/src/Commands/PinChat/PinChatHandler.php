<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PinChat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatPreference;
use Domain\Chat\Support\ChatPreferences;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * Saves the change to the actor's chat preferences.
 */
#[Handles(PinChatCommand::class)]
final readonly class PinChatHandler extends CommandHandler
{
    public function __construct(private ChatPreferences $preferences) {}

    /**
     * Pins the actor's tab of a chat.
     */
    public function handle(InboxContract $chat, Actor $actor): void
    {
        $defaultPosition = $this->preferences->requireDefaultPosition($chat, $actor);

        ChatPreference::forMember($chat, $actor)->pin($defaultPosition);
    }
}
