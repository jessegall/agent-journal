<?php

declare(strict_types=1);

namespace App\Messages\Commands\ReadUnreadMessages;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Inboxes\Policies\InboxPolicy;
use App\Messages\MessageCommand;
use App\Messages\ShownMessageList;

/**
 * Reads the messages of the actor's inboxes it has not read yet, oldest first, up to the limit, and records each read.
 *
 * @extends MessageCommand<ShownMessageList>
 */
#[HandledBy(ReadUnreadMessagesHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::ReadMessages)]
final readonly class ReadUnreadMessagesCommand extends MessageCommand
{
    public const int LIMIT = 50;
}
