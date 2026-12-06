<?php

declare(strict_types=1);

namespace App\Notifications\Commands\MarkTargetNotificationRead;

use App\Bus\Contracts\CommandHandler;
use App\Notifications\Exceptions\NotificationUnavailable;
use App\Notifications\NotificationReceiptService;
use App\Resolvers\Notifications\NotificationReceiptResolver;
use Carbon\CarbonImmutable;

final readonly class MarkTargetNotificationReadHandler implements CommandHandler
{
    public function __construct(private NotificationReceiptService $receipts) {}

    /**
     * @throws NotificationUnavailable
     */
    public function handle(MarkTargetNotificationReadCommand $command): void
    {
        $receipt = $this->receipts->ownedBy(
            $command->dispatchedBy(),
            fn (string $scopeId) => NotificationReceiptResolver::forTarget(
                $scopeId,
                $command->target->key,
                $command->target->id,
            )->optional()->resolve(),
        );

        $this->receipts->markRead($receipt, CarbonImmutable::now());
    }
}
