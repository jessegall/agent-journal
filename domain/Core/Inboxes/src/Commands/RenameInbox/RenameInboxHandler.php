<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\RenameInbox;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\RenameInboxData;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(RenameInboxCommand::class)]
final readonly class RenameInboxHandler extends CommandHandler
{
    /**
     * Renames the inbox.
     */
    public function handle(RenameInboxCommand $command, Inbox $inbox, RenameInboxData $data): Inbox
    {
        $inbox->rename($data, $command->expectedRevision);

        return $inbox;
    }
}
