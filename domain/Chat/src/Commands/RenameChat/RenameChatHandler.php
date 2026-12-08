<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RenameChat;

use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\AttachedToScope;

// ----------[ Scopes ]----------

#[Scoped(Chat::class, new AttachedToScope())]

/**
 * Renames a chat the caller is a member of.
 */
final readonly class RenameChatHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('inbox'), Scoped(ChatResolver::CONVERSATIONS)]
        private ChatResolver $chat,

    ) {}

    public function handle(RenameChatCommand $command): void
    {
        $this->chat->resolve()->inbox->rename($command->name);
    }
}
