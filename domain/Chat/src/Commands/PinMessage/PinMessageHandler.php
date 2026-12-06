<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PinMessage;

use App\Support\Resolver\Attributes\Load;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\MessagePin;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\Exceptions\MessageMissing;

/**
 * Pins a message of the chat for the caller; a message the caller already pinned stays as it is.
 */
final readonly class PinMessageHandler extends ChatCommandHandler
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
    public function handle(PinMessageCommand $command): void
    {
        $chat = $this->chat->resolve();
        $chat->assertHasMessage($command->messageId, $command->actor());
        $pinned = $chat->pinOf($command->actor(), $command->messageId);

        if ($pinned->isEmpty()) {
            MessagePin::create($command->actor(), $chat->id, $command->messageId);
        }
    }
}
