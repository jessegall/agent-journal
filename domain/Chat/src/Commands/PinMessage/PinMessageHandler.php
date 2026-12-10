<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PinMessage;

use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\Exceptions\MessageMissing;

/**
 * Pins a message of the chat for the caller; a message the caller already pinned stays as it is.
 *
 * @deprecated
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
        $chat = $this->chat->attachedTo($command->actor())->forInbox($command->inboxId)->resolve();

        $messageId = $command->messageId;

        $chat->assertHasMessage($messageId);

        $actor = $command->actor();

        $pinned = $chat->pinOf($actor, $messageId);

        if ($pinned->isEmpty()) {
            $chat->createMessagePin($actor, $messageId);
        }
    }
}
