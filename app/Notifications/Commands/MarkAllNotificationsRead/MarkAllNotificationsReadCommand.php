<?php

declare(strict_types=1);

namespace App\Notifications\Commands\MarkAllNotificationsRead;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Inboxes\Policies\InboxPolicy;
use App\Notifications\NotificationCommand;

/**
 * The acting actor marks read the next batch of its unread receipts up to the watermark of the list it saw, and
 * learns whether every one is done; later receipts stay unread.
 *
 * @extends NotificationCommand<bool>
 */
#[Authorize(InboxPolicy::class, AccessType::MarkMessagesRead)]
final readonly class MarkAllNotificationsReadCommand extends NotificationCommand
{
    public function __construct(public int $through) {}
}
