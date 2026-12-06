<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PinMessage;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\MessagePin;
use Domain\Chat\Repositories\Support\MessagePinReader;
use Domain\Chat\Resolvers\MessagePinResolver;
use Domain\Chat\Support\Exceptions\MessageMissing;

final readonly class PinMessageHandler extends ChatCommandHandler
{
    public function __construct(
        private MessagePinReader $pinnable,
        #[Resolver]
        private MessagePinResolver $messagePinResolver,
    ) {}

    /**
     * @throws MessageMissing
     */
    public function handle(PinMessageCommand $command): void
    {
        $this->pinnable->requireIn($command->inboxId, $command->messageId);

        $owner = $command->dispatchedBy();
        $pinned = $this->messagePinResolver->ownedForMessage($owner, $command->inboxId, $command->messageId)->optional()->resolve();

        if ($pinned->isEmpty()) {
            MessagePin::create($owner, $command->inboxId, $command->messageId);
        }
    }
}
