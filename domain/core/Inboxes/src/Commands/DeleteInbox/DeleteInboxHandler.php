<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\DeleteInbox;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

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
