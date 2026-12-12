<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\RemoveMessageReaction;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;

/**
 * Takes the actor's reaction from a message; a reaction the actor never gave changes nothing.
 */
final readonly class RemoveMessageReactionCommand extends MessageCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Child(Message::class)]
        public string $messageId,
        public MessageReactionData $data,
    ) {}
}
