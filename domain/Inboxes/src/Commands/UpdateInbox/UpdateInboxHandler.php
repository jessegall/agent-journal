<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\UpdateInbox;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Inboxes\Data\UpdateInboxData;
use Domain\Inboxes\Models\Inbox;

#[Handles(UpdateInboxCommand::class)]
final readonly class UpdateInboxHandler extends CommandHandler
{
    /**
     * Updates the inbox.
     */
    public function handle(Inbox $inbox, UpdateInboxData $data): Inbox
    {
        $inbox->updateWith($data);

        return $inbox;
    }
}
