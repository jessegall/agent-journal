<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\DeleteInbox;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Inboxes\Models\Inbox;

#[Handles(DeleteInboxCommand::class)]
final readonly class DeleteInboxHandler extends CommandHandler
{
    /**
     * Deletes the inbox.
     */
    public function handle(Inbox $inbox): void
    {
        $inbox->delete();
    }
}
