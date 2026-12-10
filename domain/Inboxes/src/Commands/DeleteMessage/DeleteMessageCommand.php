<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\DeleteMessage;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use Domain\Inboxes\Commands\MessageCommand;
use Domain\Inboxes\Models\Inbox;
use Domain\Inboxes\Models\Message;

/**
 * Removes a message with its readers and uploads.
 */
final readonly class DeleteMessageCommand extends MessageCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorKey,
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Child(Message::class)]
        public string $messageId,
    ) {}
}
