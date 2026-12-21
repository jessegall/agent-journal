<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveFavoriteChat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatPreference;
use Domain\Chat\Support\ChatPreferences;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * Saves the change to the actor's chat preferences.
 */
#[Handles(RemoveFavoriteChatCommand::class)]
final readonly class RemoveFavoriteChatHandler extends CommandHandler
{
    public function __construct(private ChatPreferences $preferences) {}

    /**
     * Removes the chat from the actor's favorites.
     */
    public function handle(InboxContract $chat, Actor $actor): void
    {
        $this->preferences->requireDefaultPosition($chat, $actor);

        ChatPreference::forMember($chat, $actor)->removeFavorite();
    }
}
