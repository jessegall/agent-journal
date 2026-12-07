<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReloadChatMessage;

use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\ContinuesGracefully;
use App\Bus\Enums\CommandEntry;
use App\Support\Resolver\Attributes\Lock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;

#[RunContext(CommandEntry::Application, 'fact delivery')]
/**
 * Touches the chat entry so the open page shows it again; a chat removed meanwhile changes nothing.
 */
final readonly class ReloadChatMessageHandler extends ChatCommandHandler implements ContinuesGracefully
{
    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ChatResolver $chat,

    ) {}

    public function handle(ReloadChatMessageCommand $command): void
    {
        $this->chat->resolve()->getChatMessage($command->entryId)->reload();
    }
}
