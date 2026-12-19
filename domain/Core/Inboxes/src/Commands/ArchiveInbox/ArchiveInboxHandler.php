<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ArchiveInbox;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(ArchiveInboxCommand::class)]
final readonly class ArchiveInboxHandler extends CommandHandler
{
    /**
     * Puts the inbox in the archive, out of the list of active ones.
     */
    public function handle(Inbox $inbox): Inbox
    {
        $inbox->archive();

        return $inbox;
    }
}
