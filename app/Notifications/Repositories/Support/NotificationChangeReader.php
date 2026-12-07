<?php

declare(strict_types=1);

namespace App\Notifications\Repositories\Support;

use App\Actors\ActorReference;
use App\Notifications\Data\NotificationChangeItem;
use App\Notifications\Data\NotificationChangePage;
use App\Notifications\Enums\NotificationMutationType;
use App\Notifications\Exceptions\NotificationCursorInvalid;
use App\Notifications\Models\NotificationChange;
use App\Notifications\Models\NotificationScope;
use App\Notifications\NotificationChangeCursor;
use App\Notifications\NotificationScopeKeyFactory;
use App\Notifications\Resources\NotificationScopeResource;
use App\Resolvers\Notifications\NotificationScopeResolver;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * Reads the actor's changes after a cursor in pages of twenty, through one upper version pinned when the scan began,
 * each receipt reauthorized against its current state: a receipt hidden or out of sight now reads as a removal. The
 * cursor moves over every examined version; one older than the kept changes answers reset.
 */
final readonly class NotificationChangeReader
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private NotificationScopeResolver $scope,

        // ----------[ Dependencies ]----------

        private NotificationScopeKeyFactory $scopes,
        private NotificationFeed $feed,

    ) {}

    /**
     * @throws NotificationCursorInvalid
     */
    public function since(ActorReference $actor, string $cursor): NotificationChangePage
    {
        $scope = $this->scope->for($this->scopes->keyFor($actor), $actor)->optional()->resolve()
            ->getOrThrow(NotificationCursorInvalid::create());

        $read = NotificationChangeCursor::read($cursor, $scope->id);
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
        $receiptIds = array_values(array_unique(array_map(static fn (NotificationChange $change) => $change->receipt_id, $changes)));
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

    private function readPage(NotificationScope $record, NotificationChangeCursor $read, int $upper): NotificationChangePage
    {
        $scope = $record->asResource();
        $examined = array_values($record->changesBetween($read->afterVersion, $upper, NotificationChangePage::SIZE)->all());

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
        return ! ($examined === []);
    }

    private function hasReachedLatestChange(int $afterVersion, \App\Notifications\Models\NotificationScope $scope): bool
    {
        return $afterVersion >= $scope->mutation_version;
    }
}
