<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Support;

use App\Deprecated\Notifications\Data\NotificationChangeItem;
use App\Deprecated\Notifications\Data\NotificationChangePage;
use App\Deprecated\Notifications\Enums\NotificationMutationType;
use App\Deprecated\Notifications\Exceptions\NotificationCursorInvalid;
use App\Deprecated\Notifications\Models\NotificationChange;
use App\Deprecated\Notifications\Models\NotificationScope;
use App\Deprecated\Notifications\NotificationChangeCursor;
use App\Deprecated\Notifications\Resources\NotificationScopeResource;
use PhpOption\Option;
use Spatie\LaravelData\Optional;
use App\Deprecated\Notifications\Support\NotificationFeed;

/**
 * Reads a scope's changes after a cursor in pages of twenty, through one upper version pinned when the scan began,
 * each receipt reauthorized against its current state: a receipt hidden or out of sight now reads as a removal. The
 * cursor moves over every examined version; one older than the kept changes answers reset.
 *
 * @deprecated
 */
final readonly class NotificationChangeFeed
{
    public function __construct(private NotificationFeed $feed) {}

    /**
     * The changes of an already admitted scope after the cursor; a cursor of another scope is invalid.
     *
     * @throws NotificationCursorInvalid
     */
    public function sinceInScope(NotificationScope $scope, string $since): NotificationChangePage
    {
        $read = NotificationChangeCursor::read($since, $scope->id);
        $upper = $read->isScanning() ? $read->upperVersion : $scope->mutation_version;

        if ($this->isOlderThanKept($scope, $read->afterVersion)) {
            return $this->reset($scope);
        }

        return $this->readPage($scope, $read, $upper);
    }

    /**
     * The cursor that starts catching up from this version of the scope.
     */
    public static function cursorAt(NotificationScope $scope): string
    {
        return NotificationChangeCursor::at($scope->id, $scope->mutation_version, $scope->mutation_version)->text();
    }

    private function isOlderThanKept(NotificationScope $scope, int $afterVersion): bool
    {
        if ($this->hasReachedLatestChange($afterVersion, $scope)) {
            return false;
        }

        return $scope->oldest_change_version
            ->map(fn (int $oldest) => $oldest > $afterVersion + 1)
            ->getOrElse(true);
    }

    private function reset(NotificationScope $scope): NotificationChangePage
    {
        $scopeResource = $scope->asResource();

        return NotificationChangePage::from([
            'isReset' => true,
            'version' => (string) $scopeResource->mutationVersion,
            'unread' => $scopeResource->unreadCount,
            'nextCursor' => null,
            'cursor' => self::cursorAt($scope),
            'changes' => [],
        ]);
    }

    /**
     * @param  list<NotificationChange>  $changes
     * @return list<NotificationChangeItem>
     */
    private function itemsOf(NotificationScope $scope, array $changes): array
    {
        $allReceiptIds = array_map(static fn (NotificationChange $change) => $change->receipt_id, $changes);
        $receiptIds = array_values(array_unique($allReceiptIds));
        $receipts = $scope->receiptsAmong($receiptIds);

        $items = $this->feed->itemsOf(array_values($receipts));

        return array_map(function (NotificationChange $change) use ($items): NotificationChangeItem {
            $item = Option::fromArraysValue($items, $change->receipt_id);
            $changeResource = $change->asResource();

            return NotificationChangeItem::from([
                'version' => (string) $changeResource->version,
                'type' => $item->isEmpty() ? NotificationMutationType::Remove : $changeResource->mutationType,
                'receiptId' => $change->receipt_id,
                'item' => $item->getOrElse(Optional::create()),
            ]);
        }, $changes);
    }

    /**
     * @param  list<NotificationChange>  $examined
     */
    private function last(array $examined, int $upper): int
    {
        if (! $this->hasExaminedChanges($examined)) {
            return $upper;
        }

        return end($examined)->version;
    }

    private function nextCursor(bool $isDone, NotificationScopeResource $scope, int $after, int $upper): string|null
    {
        if ($isDone) {
            return null;
        }

        return NotificationChangeCursor::at($scope->id, $after, $upper)->text();
    }

    private function readPage(
        NotificationScope $record,
        NotificationChangeCursor $read,
        int $upper,
    ): NotificationChangePage {
        $scope = $record->asResource();
        $changes = $record->changesBetween($read->afterVersion, $upper, NotificationChangePage::SIZE);
        $examined = array_values($changes->all());

        $last = $this->last($examined, $upper);
        $isDone = $examined === [] || $last >= $upper || count($examined) < NotificationChangePage::SIZE;
        $after = $isDone ? $upper : $last;

        return NotificationChangePage::from([
            'isReset' => false,
            'version' => (string) $scope->mutationVersion,
            'unread' => $scope->unreadCount,
            'nextCursor' => $this->nextCursor($isDone, $scope, $after, $upper),
            'cursor' => NotificationChangeCursor::at($scope->id, $after, $isDone ? $after : $upper)->text(),
            'changes' => $this->itemsOf($record, $examined),
        ]);
    }

    /**
     * @param  array<array-key, mixed>  $examined
     *
     * @phpstan-assert-if-true !array{} $examined
     */
    private function hasExaminedChanges(array $examined): bool
    {
        return $examined !== [];
    }

    private function hasReachedLatestChange(int $afterVersion, NotificationScope $scope): bool
    {
        return $afterVersion >= $scope->mutation_version;
    }
}
