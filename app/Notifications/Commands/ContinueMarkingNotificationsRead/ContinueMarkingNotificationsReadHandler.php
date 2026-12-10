<?php

declare(strict_types=1);

namespace App\Notifications\Commands\ContinueMarkingNotificationsRead;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Notifications\Commands\ChangeNotificationReceipt\ChangeNotificationReceiptCommand;
use App\Notifications\Enums\ReceiptChange;
use App\Notifications\Jobs\ContinueMarkingNotificationsRead;
use App\Notifications\Models\NotificationReceipt;
use App\Notifications\Models\NotificationScope;
use App\Resolvers\Notifications\NotificationScopeResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

#[Atomic]

/**
 * Marks the next batch of the scope's unread receipts up to its Mark all watermark, under the scope's lock, and
 * answers whether the whole Mark all is done; the scope keeps where it reached, and the next batch is queued.
 */
final readonly class ContinueMarkingNotificationsReadHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * How many receipts one Mark all batch marks in its own short transaction.
     */
    public const int MARK_ALL_BATCH = 200;

    /**
     * @param  NotificationScopeResolver<NotificationScope>  $scope
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private NotificationScopeResolver $scope,

    ) {}

    /**
     * @return Generator<int, ChangeNotificationReceiptCommand|ContinueMarkingNotificationsRead, mixed, bool>
     */
    public function handle(ContinueMarkingNotificationsReadCommand $command): Generator
    {
        $scope = $this->scope->resolve();

        if (! $scope->isMarkingAll()) {
            return true;
        }

        $batch = $scope->nextMarkAllBatch(self::MARK_ALL_BATCH);

        foreach ($batch as $receipt) {
            yield new ChangeNotificationReceiptCommand($scope->id, $receipt->id, ReceiptChange::MarkRead);
        }

        $isDone = $this->recordReach($scope, $batch);

        if (! $isDone) {
            yield new ContinueMarkingNotificationsRead($scope->id);
        }

        return $isDone;
    }

    /**
     * Keeps where the Mark all reached, or ends it after its last batch, and answers whether it is done.
     *
     * @param  list<NotificationReceipt>  $batch
     */
    private function recordReach(NotificationScope $scope, array $batch): bool
    {
        $scope->refresh();

        if ($this->isLastReceiptBatch($batch)) {
            $scope->finishMarkAll();

            return true;
        }

        $scope->advanceMarkAll(end($batch)->sequence);

        return false;
    }

    /**
     * @param  list<NotificationReceipt>  $batch
     *
     * @phpstan-assert-if-false =non-empty-list<NotificationReceipt> $batch
     */
    private function isLastReceiptBatch(array $batch): bool
    {
        return count($batch) < self::MARK_ALL_BATCH;
    }
}
