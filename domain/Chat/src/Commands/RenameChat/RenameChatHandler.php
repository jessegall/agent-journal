<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RenameChat;

use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;

/**
 * Renames a chat the caller is a member of.
 *
 * @deprecated
 */
final readonly class RenameChatHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('inbox')]
        private ChatResolver $chat,

    ) {}

    public function handle(RenameChatCommand $command): void
    {
        $this->chat->attachedTo($command->actor())->forInbox($command->inboxId)->conversations()->resolve()->inbox->rename($command->name);
    }
}
