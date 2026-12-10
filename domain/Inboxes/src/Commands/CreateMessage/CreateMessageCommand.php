<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\CreateMessage;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Inboxes\Commands\MessageCommand;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\Models\Inbox;

/**
 * Writes a message in an inbox, as the actor the command names.
 */
final readonly class CreateMessageCommand extends MessageCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorKey,
        #[Target(Inbox::class)]
        public string $inboxId,
        public CreateMessageData $data,
    ) {}
}
