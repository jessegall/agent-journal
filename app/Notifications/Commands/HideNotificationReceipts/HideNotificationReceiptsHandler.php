<?php

declare(strict_types=1);

namespace App\Notifications\Commands\HideNotificationReceipts;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Messages\Events\NotificationsCancelled;
use App\Notifications\Commands\ChangeNotificationReceipt\ChangeNotificationReceiptCommand;
use App\Notifications\Enums\ReceiptChange;
use App\Notifications\Models\NotificationReceipt;
use App\Notifications\NotificationScopeKeyFactory;
use App\Resolvers\Notifications\RecipientScopeResolver;
use Generator;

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
