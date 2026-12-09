<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UnpinMessage;

use App\Support\Resolver\Attributes\Scoped;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\AttachedToScope;
use Domain\Chat\Support\Exceptions\MessageMissing;

// ----------[ Scopes ]----------

#[Scoped(Chat::class, new AttachedToScope())]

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

        private ChatResolver $chat,

    ) {}

    /**
     * @throws MessageMissing
     */
    public function handle(UnpinMessageCommand $command): void
    {
        $chat = $this->chat->resolve();

        $messageId = $command->messageId;

        $chat->assertHasMessage($messageId);

        $pinned = $chat->pinOf($command->actor(), $messageId);

        if ($pinned->isDefined()) {
            $chat->deleteMessagePin($pinned->get()->id);
        }
    }
}
