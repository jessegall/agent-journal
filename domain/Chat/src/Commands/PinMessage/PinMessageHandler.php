<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PinMessage;

use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\AuthenticatedActor;
use App\Support\Resolver\Scopes\EntryValue;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\MessagePin;
use Domain\Chat\Repositories\Support\MessagePinReader;
use Domain\Chat\Resolvers\MessagePinResolver;
use Domain\Chat\Resolvers\Scopes\MessageScope;
use Domain\Chat\Support\Exceptions\MessageMissing;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(MessagePin::class, [
    AuthenticatedActor::class,
    new MessageScope(new EntryValue('command.messageId')),
])]

final readonly class PinMessageHandler extends ChatCommandHandler
{
    /**
     * @param  MessagePinResolver<Option<MessagePin>>  $pin
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::OPTIONAL)]
        private MessagePinResolver $pin,

        // ----------[ Dependencies ]----------

        private MessagePinReader $pinnable,

    ) {}

    /**
     * @throws MessageMissing
     */
    public function handle(PinMessageCommand $command): void
    {
        $this->pinnable->requireIn($command->inboxId, $command->messageId);

        $owner = $command->dispatchedBy();
        $pinned = $this->pin->resolve();

        if ($pinned->isEmpty()) {
            MessagePin::create($owner, $command->inboxId, $command->messageId);
        }
    }
}
