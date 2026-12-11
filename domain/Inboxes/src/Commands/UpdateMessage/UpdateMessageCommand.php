<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\UpdateMessage;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Inboxes\Commands\MessageCommand;
use Domain\Inboxes\Data\UpdateMessageData;
use Domain\Inboxes\Models\Inbox;
use Domain\Inboxes\Models\Message;

/**
 * Changes a message's body, by its writer.
 */
final readonly class UpdateMessageCommand extends MessageCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Child(Message::class)]
        public string $messageId,
        public UpdateMessageData $data,
    ) {}
}
