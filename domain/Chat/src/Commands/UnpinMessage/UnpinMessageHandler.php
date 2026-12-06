<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UnpinMessage;

use App\Support\Resolver\Attributes\Load;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\Exceptions\MessageMissing;

/**
 * Removes the caller's pin of a message of the chat, when there is one.
 */
final readonly class UnpinMessageHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Load('activeMembers')]
        private ChatResolver $chat,

    ) {}

    /**
     * @throws MessageMissing
     */
    public function handle(UnpinMessageCommand $command): void
    {
        $chat = $this->chat->resolve();
        $chat->assertHasMessage($command->messageId, $command->actor());
        $pinned = $chat->pinOf($command->actor(), $command->messageId);

        if ($pinned->isDefined()) {
            $pinned->get()->remove();
        }
    }
}
