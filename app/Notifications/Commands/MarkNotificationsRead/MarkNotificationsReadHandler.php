<?php

declare(strict_types=1);

namespace App\Notifications\Commands\MarkNotificationsRead;

use App\Bus\Contracts\CommandHandler;
use App\Notifications\Dtos\NotificationReceiptReference;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Dtos\NotificationWatermark;
use App\Notifications\Exceptions\NotificationUnavailable;
use App\Notifications\Models\NotificationReceipt;
use App\Notifications\Models\NotificationScope;
use App\Notifications\NotificationReceiptService;
use Carbon\CarbonImmutable;
use PhpOption\Option;

/**
 * Marks the selected receipts of the actor read now; a batch up to a watermark answers whether every one is done.
 */
final readonly class MarkNotificationsReadHandler implements CommandHandler
{
    public function __construct(private NotificationReceiptService $receipts) {}

    /**
     * @throws NotificationUnavailable
     */
    public function handle(MarkNotificationsReadCommand $command): bool
    {
        $selection = $command->selection;

        $now = CarbonImmutable::now();

        if ($selection instanceof NotificationWatermark) {
            return $this->receipts->markAllThrough($command->actor(), $selection->through, $now);
        }

        $find = fn (NotificationScope $scope): Option => $this->receiptIn($scope, $selection);
        $receipt = $this->receipts->ownedBy($command->actor(), $find);

        $this->receipts->markRead($receipt, $now);

        return true;
    }

    /**
     * The receipt the selection names in the actor's scope, if it holds one.
     *
     * @return Option<NotificationReceipt>
     */
    private function receiptIn(
        NotificationScope $scope,
        NotificationReceiptReference|NotificationTarget $selection,
    ): Option {
        if ($selection instanceof NotificationReceiptReference) {
            return $scope->receiptWithId($selection->receiptId);
        }

        return $scope->receiptForSubject($selection->key, $selection->id);
    }
}
