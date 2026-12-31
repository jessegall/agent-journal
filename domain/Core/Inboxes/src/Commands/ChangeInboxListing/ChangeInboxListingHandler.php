<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ChangeInboxListing;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\InboxListingData;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(ChangeInboxListingCommand::class)]
final readonly class ChangeInboxListingHandler extends CommandHandler
{
    /**
     * Keeps whether the chat stands in the lists, for the extension it is of.
     */
    public function handle(Inbox $inbox, InboxListingData $data): void
    {
        $inbox->changeListing($data);
    }
}
