<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\AddMessageReaction;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Inboxes\Commands\MessageCommand;
use Domain\Inboxes\Data\MessageReactionData;
use Domain\Inboxes\Models\Inbox;
use Domain\Inboxes\Models\Message;

/**
 * Gives a message the actor's reaction; a reaction the actor already gave stays as it is.
 */
final readonly class AddMessageReactionCommand extends MessageCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Child(Message::class)]
        public string $messageId,
        public MessageReactionData $data,
    ) {}
}
