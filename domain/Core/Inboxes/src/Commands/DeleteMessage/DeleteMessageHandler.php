<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\DeleteMessage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Message;

#[Handles(DeleteMessageCommand::class)]
final readonly class DeleteMessageHandler extends CommandHandler
{
    /**
     * Deletes the message.
     */
    public function handle(Message $message): void
    {
        $message->delete();
    }
}
