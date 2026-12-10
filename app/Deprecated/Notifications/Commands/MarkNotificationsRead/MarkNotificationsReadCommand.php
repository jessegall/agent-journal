<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Commands\MarkNotificationsRead;

use App\Deprecated\Notifications\Dtos\NotificationReceiptReference;
use App\Deprecated\Notifications\Dtos\NotificationTarget;
use App\Deprecated\Notifications\Dtos\NotificationWatermark;
use App\Deprecated\Notifications\NotificationCommand;

/**
 * The acting actor marks read one of its notification receipts, the receipt of one target, or the next batch of its
 * unread receipts up to the watermark of the list it saw, and learns whether every one is done.
 *
 * @extends NotificationCommand<bool>
 *
 * @deprecated
 */
final readonly class MarkNotificationsReadCommand extends NotificationCommand
{
    public function __construct(
        public NotificationReceiptReference|NotificationTarget|NotificationWatermark $selection,
    ) {}
}
