<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Bus\CommandTarget;
use App\Inboxes\Models\Inbox;

/**
 * A command that acts on one inbox: the bus authorizes it on that inbox, read locked, and hands it to the handler. A
 * command implements it and uses ReadsInboxTarget.
 */
interface InboxTarget extends CommandTarget, InboxEntity
{
    public const string MODEL = Inbox::class;
}
