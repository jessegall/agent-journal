<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\UnarchiveInbox;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(UnarchiveInboxCommand::class)]
final readonly class UnarchiveInboxHandler extends CommandHandler
{
    /**
     * Takes the inbox out of the archive, back to the active ones.
     */
    public function handle(Inbox $inbox): Inbox
    {
        $inbox->unarchive();

        return $inbox;
    }
}
