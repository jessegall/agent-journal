<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\CreateInbox;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;

/**
 * Makes the inbox.
 *
 * @deprecated
 */
final readonly class CreateInboxHandler implements CommandHandler
{
    public function handle(CreateInboxCommand $command): Inbox
    {
        return Inbox::create($command->label);
    }
}
