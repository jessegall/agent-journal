<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Commands\ChangeNotificationReceipt;

use App\Deprecated\Notifications\Enums\ReceiptChange;
use App\Deprecated\Notifications\NotificationCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Marks one receipt read or hides it under its scope's lock, so the scope's unread count and change log follow; only
 * marking notifications read and hiding a target's receipts run it.
 *
 * @extends NotificationCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class ChangeNotificationReceiptCommand extends NotificationCommand
{
    public function __construct(
        public string $scopeId,
        public string $receiptId,
        public ReceiptChange $change,
    ) {}
}
