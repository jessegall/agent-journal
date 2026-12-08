<?php

declare(strict_types=1);

namespace App\Notifications\Commands\ChangeNotificationReceipt;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Notifications\Enums\ReceiptChange;
use App\Notifications\NotificationCommand;
use App\Support\Data\RecordIdentity;

/**
 * Marks one receipt read or hides it under its scope's lock, so the scope's unread count and change log follow; only
 * marking notifications read and hiding a target's receipts run it.
 *
 * @extends NotificationCommand<RecordIdentity>
 */
#[HandledBy(ChangeNotificationReceiptHandler::class)]
#[CommandEntryAttribute(CommandEntry::EngineCleanup, 'change a notification receipt')]
final readonly class ChangeNotificationReceiptCommand extends NotificationCommand
{
    public function __construct(
        public string $scopeId,
        public string $receiptId,
        public ReceiptChange $change,
    ) {}
}
