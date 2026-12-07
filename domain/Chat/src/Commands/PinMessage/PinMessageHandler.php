<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PinMessage;

use App\Support\Resolver\Attributes\Scoped;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\MessagePin;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\AttachedToScope;
use Domain\Chat\Support\Exceptions\MessageMissing;

// ----------[ Scopes ]----------

#[Scoped(Chat::class, new AttachedToScope())]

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

        private ChatResolver $chat,

    ) {}

    /**
     * @throws MessageMissing
     */
    public function handle(PinMessageCommand $command): void
    {
        $chat = $this->chat->resolve();

        $messageId = $command->messageId;

        $chat->assertHasMessage($messageId);

        $actor = $command->actor();

        $pinned = $chat->pinOf($actor, $messageId);

        if ($pinned->isEmpty()) {
            MessagePin::create($actor, $chat->id, $messageId);
        }
    }
}
