<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UnpinChat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatPreference;
use Domain\Chat\Support\ChatPreferences;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * Saves the change to the actor's chat preferences.
 */
#[Handles(UnpinChatCommand::class)]
final readonly class UnpinChatHandler extends CommandHandler
{
    public function __construct(private ChatPreferences $preferences) {}

    /**
     * Returns the actor's tab to the unpinned group.
     */
    public function handle(InboxContract $chat, Actor $actor): void
    {
        $this->preferences->requireDefaultPosition($chat, $actor);

        ChatPreference::forMember($chat, $actor)->unpin();
    }
}
