<?php

declare(strict_types=1);

namespace App\Notifications\Commands\MarkNotificationRead;

use App\Notifications\Models\NotificationScope;
use App\Bus\Contracts\CommandHandler;
use App\Notifications\Exceptions\NotificationUnavailable;
use App\Notifications\NotificationReceiptService;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

final readonly class MarkNotificationReadHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------


        // ----------[ Dependencies ]----------

        private NotificationReceiptService $receipts,

    ) {}

    /**
     * @throws NotificationUnavailable
     */
    public function handle(MarkNotificationReadCommand $command): void
    {
        $receipt = $this->receipts->ownedBy(
            $command->actor(),
            static fn (NotificationScope $scope) => $scope->receiptWithId($command->receiptId),
        );

        $this->receipts->markRead($receipt, CarbonImmutable::now());
    }
}
