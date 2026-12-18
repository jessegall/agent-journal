<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\DeleteMessage;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;

/**
 * Removes a message with its readers and uploads.
 *
 * @extends MessageCommand<null>
 */
final readonly class DeleteMessageCommand extends MessageCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Child(Message::class)]
        public string $messageId,
    ) {}
}
