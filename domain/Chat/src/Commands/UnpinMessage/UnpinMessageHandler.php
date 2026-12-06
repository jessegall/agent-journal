<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UnpinMessage;

use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\MessagePin;
use Domain\Chat\Repositories\Support\MessagePinReader;
use Domain\Chat\Support\Exceptions\MessageMissing;

final readonly class UnpinMessageHandler extends ChatCommandHandler
{
    public function __construct(
        private MessagePinReader $pinnable,
    ) {}

    /**
     * Removes the caller's pin of the message in the conversation, when there is one.
     *
     * @throws MessageMissing
     */
    public function handle(UnpinMessageCommand $command): void
    {
        $this->pinnable->requireIn($command->inboxId, $command->messageId);

        MessagePin::query()
            ->ownedBy($command->dispatchedBy())
            ->ofMessage($command->inboxId, $command->messageId)
            ->delete();
    }
}
