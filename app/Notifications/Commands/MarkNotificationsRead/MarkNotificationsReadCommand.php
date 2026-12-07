<?php

declare(strict_types=1);

namespace App\Notifications\Commands\MarkNotificationsRead;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Inboxes\Policies\InboxPolicy;
use App\Notifications\Dtos\NotificationReceiptReference;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Dtos\NotificationWatermark;
use App\Notifications\NotificationCommand;

/**
 * The acting actor marks read one of its notification receipts, the receipt of one target, or the next batch of its
 * unread receipts up to the watermark of the list it saw, and learns whether every one is done.
 *
 * @extends NotificationCommand<bool>
 */
#[HandledBy(MarkNotificationsReadHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::MarkMessagesRead)]
final readonly class MarkNotificationsReadCommand extends NotificationCommand
{
    public function __construct(
        public NotificationReceiptReference|NotificationTarget|NotificationWatermark $selection,
    ) {}
}
