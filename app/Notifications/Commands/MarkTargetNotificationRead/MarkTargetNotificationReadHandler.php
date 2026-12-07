<?php

declare(strict_types=1);

namespace App\Notifications\Commands\MarkTargetNotificationRead;

use App\Notifications\Models\NotificationScope;
use App\Bus\Contracts\CommandHandler;
use App\Notifications\Exceptions\NotificationUnavailable;
use App\Notifications\NotificationReceiptService;
use App\Support\Resolver\Attributes\Resolver;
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
        $receipt = $this->receipts->ownedBy(
            $command->actor(),
            static fn (NotificationScope $scope) => $scope->receiptAbout($command->target->key, $command->target->id),
        );

        $this->receipts->markRead($receipt, CarbonImmutable::now());
    }
}
