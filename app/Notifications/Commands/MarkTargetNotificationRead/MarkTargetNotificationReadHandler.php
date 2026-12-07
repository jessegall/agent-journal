<?php

declare(strict_types=1);

namespace App\Notifications\Commands\MarkTargetNotificationRead;

use App\Bus\Contracts\CommandHandler;
use App\Notifications\Exceptions\NotificationUnavailable;
use App\Notifications\Models\NotificationScope;
use App\Notifications\NotificationReceiptService;
use Carbon\CarbonImmutable;

final readonly class MarkTargetNotificationReadHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        // ----------[ Dependencies ]----------

        private NotificationReceiptService $receipts,

    ) {}

    /**
     * @throws NotificationUnavailable
     */
    public function handle(MarkTargetNotificationReadCommand $command): void
    {
        $target = $command->target;

        $receipt = $this->receipts->ownedBy(
            $command->actor(),
            static fn (NotificationScope $scope) => $scope->receiptForSubject($target->key, $target->id),
        );

        $this->receipts->markRead($receipt, CarbonImmutable::now());
    }
}
