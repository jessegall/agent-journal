<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\ReadMessage;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Inboxes\Commands\MessageCommand;
use Domain\Inboxes\Models\Inbox;
use Domain\Inboxes\Models\Message;

/**
 * Opens a message: records the actor as its reader and gives the message back.
 */
final readonly class ReadMessageCommand extends MessageCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Child(Message::class)]
        public string $messageId,
    ) {}
}
