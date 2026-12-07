<?php

declare(strict_types=1);

namespace App\Notifications\Commands\MarkNotificationRead;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Inboxes\Policies\InboxPolicy;
use App\Notifications\NotificationCommand;

/**
 * The acting actor marks one of its own notification receipts read; marking it again changes nothing.
 *
 * @extends NotificationCommand<null>
 */
#[Authorize(InboxPolicy::class, AccessType::MarkMessagesRead)]
final readonly class MarkNotificationReadCommand extends NotificationCommand
{
    public function __construct(public string $receiptId) {}
}
