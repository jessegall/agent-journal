<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReloadChatMessage;

use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use PhpOption\Option;

/**
 * Touches the chat entry so the open page shows it again; a chat removed meanwhile changes nothing.
 *
 * @deprecated
 */
final readonly class ReloadChatMessageHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Option<Chat>>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private ChatResolver $chat,

    ) {}

    public function handle(ReloadChatMessageCommand $command): void
    {
        // A message can be reloaded for a chat that was just removed; then there is nothing to reload.
        $chat = $this->chat->forInbox($command->inboxId)->resolve();

        if ($chat->isEmpty()) {
            return;
        }

        $chat->get()->getChatMessage($command->entryId)->reload();
    }
}
