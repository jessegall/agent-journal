<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Commands\ChangeNotificationReceipt;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Notifications\Enums\NotificationMutationType;
use App\Deprecated\Notifications\Enums\ReceiptChange;
use App\Deprecated\Notifications\Models\NotificationReceipt;
use App\Deprecated\Notifications\Models\NotificationScope;
use App\Deprecated\Resolvers\Notifications\NotificationScopeResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use App\Deprecated\Notifications\Commands\ChangeNotificationReceipt\ChangeNotificationReceiptCommand;

/**
 * Changes the receipt, then moves the scope's unread count when the receipt stopped or started counting, and logs
 * the change; a change that changes nothing leaves the scope as it is.
 *
 * @deprecated
 */
final readonly class ChangeNotificationReceiptHandler implements CommandHandler
{
    /**
     * @param  NotificationScopeResolver<NotificationScope>  $scope
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private NotificationScopeResolver $scope,

    ) {}

    public function handle(ChangeNotificationReceiptCommand $command): NotificationReceipt
    {
        $scope = $this->scope->byId($command->scopeId)->resolve();

        $receipt = $scope->getNotificationReceipt($command->receiptId);
        $wasCounted = $receipt->isCounted();

        if (! $this->changes($command->change, $receipt)) {
            return $receipt;
        }

        $this->followCount($scope, $wasCounted, $receipt->isCounted());
        $scope->createNotificationChange($receipt, $this->mutationOf($receipt));

        return $receipt;
    }

    /**
     * Makes the change and answers whether it changed the receipt.
     */
    private function changes(ReceiptChange $change, NotificationReceipt $receipt): bool
    {
        $now = CarbonImmutable::now();

        return match ($change) {
            ReceiptChange::MarkRead => $receipt->markRead($now),
            ReceiptChange::Hide => $receipt->hide($now),
        };
    }

    private function followCount(NotificationScope $scope, bool $wasCounted, bool $isCounted): void
    {
        match (true) {
            $wasCounted && ! $isCounted => $scope->removeUnread(),
            ! $wasCounted && $isCounted => $scope->addUnread(),
            default => $scope->recordChange(),
        };
    }

    private function mutationOf(NotificationReceipt $receipt): NotificationMutationType
    {
        if ($receipt->isHidden()) {
            return NotificationMutationType::Remove;
        }

        return NotificationMutationType::Update;
    }
}
