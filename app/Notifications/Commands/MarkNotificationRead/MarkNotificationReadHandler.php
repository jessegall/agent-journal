<?php

declare(strict_types=1);

namespace App\Notifications\Commands\MarkNotificationRead;

use App\Bus\Contracts\CommandHandler;
use App\Notifications\Exceptions\NotificationUnavailable;
use App\Notifications\NotificationReceiptService;
use App\Resolvers\Notifications\NotificationReceiptResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

final readonly class MarkNotificationReadHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private NotificationReceiptResolver $receipt,

        // ----------[ Dependencies ]----------

        private NotificationReceiptService $receipts,

    ) {}

    /**
     * @throws NotificationUnavailable
     */
    public function handle(MarkNotificationReadCommand $command): void
    {
        $receipt = $this->receipts->ownedBy(
            $command->dispatchedBy(),
            fn (string $scopeId) => $this->receipt->inScopeWithId($scopeId, $command->receiptId)->optional()->resolve(),
        );

        $this->receipts->markRead($receipt, CarbonImmutable::now());
    }
}
