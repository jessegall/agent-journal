<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Commands\HideNotificationReceipts;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Messages\Events\NotificationsCancelled;
use App\Deprecated\Notifications\Commands\ChangeNotificationReceipt\ChangeNotificationReceiptCommand;
use App\Deprecated\Notifications\Enums\ReceiptChange;
use App\Deprecated\Notifications\Models\NotificationReceipt;
use App\Deprecated\Notifications\NotificationScopeKeyFactory;
use App\Deprecated\Resolvers\Notifications\RecipientScopeResolver;
use Generator;
use App\Deprecated\Notifications\Commands\HideNotificationReceipts\HideNotificationReceiptsCommand;

// ----------[ Attributes ]----------

/**
 * @deprecated
 */
#[Atomic]

/**
 * Hides the recipient's visible receipts of the targets one by one under their scope's lock, and notifies the
 * recipient's open views to drop them once any went.
 */
final readonly class HideNotificationReceiptsHandler implements CommandHandler
{
    use InteractsWithBus;

    public function __construct(
        private NotificationScopeKeyFactory $scopes,
    ) {}

    /**
     * @return Generator<int, ChangeNotificationReceiptCommand|AfterCommit, mixed, int>
     */
    public function handle(HideNotificationReceiptsCommand $command): Generator
    {
        $receipts = $this->visibleReceiptsOf($command);

        foreach ($receipts as $receipt) {
            yield new ChangeNotificationReceiptCommand($receipt->scope_id, $receipt->id, ReceiptChange::Hide);
        }

        $hidden = count($receipts);

        if ($this->hasHiddenAny($hidden)) {
            yield $this->afterCommit(new NotificationsCancelled($command->recipient));
        }

        return $hidden;
    }

    /**
     * Up to the command's limit of the recipient's visible receipts of the targets; none when it has no scope.
     *
     * @return list<NotificationReceipt>
     */
    private function visibleReceiptsOf(HideNotificationReceiptsCommand $command): array
    {
        $recipient = $command->recipient;
        $key = $this->scopes->keyFor($recipient);
        $scope = RecipientScopeResolver::of($key, $recipient)->resolve();

        if ($scope->isEmpty()) {
            return [];
        }

        return $scope->get()->visibleReceiptsTargeting($command->targetType, $command->limit, $command->targetIds);
    }

    private function hasHiddenAny(int $hidden): bool
    {
        return $hidden > 0;
    }
}
