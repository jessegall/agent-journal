<?php

declare(strict_types=1);

namespace App\Notifications\Commands\MarkNotificationRead;

use App\Bus\Contracts\CommandHandler;
use App\Notifications\Exceptions\NotificationUnavailable;
use App\Notifications\Models\NotificationReceipt;
use App\Notifications\NotificationReceiptService;
use Carbon\CarbonImmutable;

final readonly class MarkNotificationReadHandler implements CommandHandler
{
    public function __construct(private NotificationReceiptService $receipts) {}

    /**
     * @throws NotificationUnavailable
     */
    public function handle(MarkNotificationReadCommand $command): void
    {
        $receipt = $this->receipts->ownedBy(
            $command->dispatchedBy(),
            fn (string $scopeId) => NotificationReceipt::findInScope($scopeId, $command->receiptId),
        );

        $this->receipts->markRead($receipt, CarbonImmutable::now());
    }
}
