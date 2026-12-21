<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\MoveChatTab;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Chat\Models\ChatPreference;
use Domain\Chat\Support\ChatPreferences;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * Saves the change to the actor's chat preferences.
 */
#[Handles(MoveChatTabCommand::class)]
final readonly class MoveChatTabHandler extends CommandHandler
{
    public function __construct(private ChatPreferences $preferences) {}

    /**
     * Moves the tab relative to the tabs named in the command.
     *
     * @param  InboxContract  $chat
     * @param  Actor  $actor
     * @param  Option<InboxContract>  $afterChat
     * @param  Option<InboxContract>  $beforeChat
     */
    public function handle(InboxContract $chat, Actor $actor, Option $afterChat, Option $beforeChat): void
    {
        $defaultPosition = $this->preferences->requireDefaultPosition($chat, $actor);
        $after = $afterChat->map($this->positionOf(?, $actor));
        $before = $beforeChat->map($this->positionOf(?, $actor));

        ChatPreference::forMember($chat, $actor)->moveBetween($defaultPosition, $after, $before);
    }

    /**
     * The position of a neighboring tab, after checking the actor still belongs to that chat.
     */
    private function positionOf(InboxContract $chat, Actor $actor): float
    {
        $defaultPosition = $this->preferences->requireDefaultPosition($chat, $actor);

        return ChatPreference::forMember($chat, $actor)->position($defaultPosition);
    }
}
