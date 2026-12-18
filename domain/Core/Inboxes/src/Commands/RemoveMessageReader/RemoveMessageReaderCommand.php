<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\RemoveMessageReader;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Resources\MessageResource;

/**
 * Makes a message unread again for the actor the command names.
 *
 * @extends MessageCommand<MessageResource>
 */
final readonly class RemoveMessageReaderCommand extends MessageCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Child(Message::class)]
        public string $messageId,
    ) {}
}
