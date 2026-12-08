<?php

declare(strict_types=1);

namespace App\Notifications\Commands\HideNotificationReceipts;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Messages\Events\NotificationsCancelled;
use App\Notifications\NotificationService;
use Generator;

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Hides the recipient's receipts of the targets one by one under their scope's lock, and notifies the recipient's open
 * views to drop them once any went.
 */
final readonly class HideNotificationReceiptsHandler implements CommandHandler
{
    use InteractsWithBus;

    public function __construct(private NotificationService $notifications) {}

    /**
     * @return Generator<int, AfterCommit, mixed, int>
     */
    public function handle(HideNotificationReceiptsCommand $command): Generator
    {
        $recipient = $command->recipient;

        $hidden = $this->notifications->cancelTargets(
            $command->targetType,
            $command->targetIds,
            $recipient,
            $command->limit,
        );

        if ($this->hasHiddenAny($hidden)) {
            yield $this->afterCommit(new NotificationsCancelled($recipient));
        }

        return $hidden;
    }

    private function hasHiddenAny(int $hidden): bool
    {
        return $hidden > 0;
    }
}
