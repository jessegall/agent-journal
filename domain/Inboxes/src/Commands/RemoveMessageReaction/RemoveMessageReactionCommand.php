<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\RemoveMessageReaction;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Inboxes\Commands\MessageCommand;
use Domain\Inboxes\Data\MessageReactionData;
use Domain\Inboxes\Models\Inbox;
use Domain\Inboxes\Models\Message;

/**
 * Takes the actor's reaction from a message; a reaction the actor never gave changes nothing.
 */
final readonly class RemoveMessageReactionCommand extends MessageCommand implements AuthenticatedCommand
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
