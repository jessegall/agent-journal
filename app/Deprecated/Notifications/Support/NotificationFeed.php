<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Support;

use App\Deprecated\Notifications\Contracts\NotificationTargetQuery;
use App\Deprecated\Notifications\Data\NotificationDestination;
use App\Deprecated\Notifications\Data\NotificationItem;
use App\Deprecated\Notifications\Data\NotificationPage;
use App\Deprecated\Notifications\Dtos\NotificationLink;
use App\Deprecated\Notifications\Exceptions\NotificationCursorInvalid;
use App\Deprecated\Notifications\Models\NotificationReceipt;
use App\Deprecated\Notifications\Models\NotificationScope;
use App\Deprecated\Notifications\NotificationCursor;
use App\Deprecated\Notifications\NotificationTargetRegistry;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;
use App\Deprecated\Notifications\Support\NotificationChangeFeed;

/**
 * Reads the actor's notifications newest first by sequence, twenty to a page, each target authorized again on every
 * read. The unread count is the scope's own counter, never a count of rows; hidden receipts never show.
 *
 * @deprecated
 */
final readonly class NotificationFeed
{
    public function __construct(private NotificationTargetRegistry $targets) {}

    /**
     * A page of an already admitted scope: its count, version and replay cursor from the scope, and the receipts
     * before the cursor, each target authorized again.
     *
     * @throws NotificationCursorInvalid
     */
    public function pageOf(NotificationScope $scope, string|null $cursor = null): NotificationPage
    {
        $scopeResource = $scope->asResource();

        $before = $this->before($cursor, $scope);
        $examined = $scope->visibleReceiptsBefore($before, NotificationPage::SIZE + 1)->values();
        $receipts = [...$examined->take(NotificationPage::SIZE)->values()];
        $last = end($receipts);
        $hasOlder = count($examined) > NotificationPage::SIZE && $last !== false;

        return NotificationPage::from([
            'through' => $receipts === [] ? null : (string) $receipts[0]->sequence,
            'version' => (string) $scopeResource->mutationVersion,
            'unread' => $scopeResource->unreadCount,
            'nextCursor' => $this->nextCursor($hasOlder, $scope, $last),
            'changesCursor' => NotificationChangeFeed::cursorAt($scope),
            'items' => array_values($this->itemsOf($receipts)),
        ]);
    }

    /**
     * The receipt as the actor may see it now, reauthorized against its target: none when it is hidden or its
     * target may not even be named, a generic unavailable item when the target is gone but may be.
     *
     * @param  array<string, array<int|string, NotificationLink>>  $links  by target key, then target id
     * @return Option<NotificationItem>
     */
    private function itemOf(NotificationReceipt $receipt, array $links): Option
    {
        $receiptResource = $receipt->asResource();

        $occurrence = $receiptResource->occurrence->resolve();
        $resolver = $this->targets->resolverFor($occurrence->targetKey);
        $linksOfTarget = Option::fromArraysValue($links, $occurrence->targetKey)->getOrElse([]);
        $link = Option::fromArraysValue($linksOfTarget, $occurrence->targetId);

        if ($this->shouldHideReceipt($receipt, $link, $resolver)) {
            return None::create();
        }

        $notificationItem = NotificationItem::from([
            'id' => $receiptResource->id,
            'sequence' => $receiptResource->sequence,
            'readAt' => $receiptResource->readAt,
            'title' => $link->map(fn (NotificationLink $found) => $found->title)
                ->getOrElse(NotificationItem::UNAVAILABLE_TITLE),
            'target' => $link->map(fn (NotificationLink $found) => new NotificationDestination(
                $occurrence->targetKey,
                $occurrence->targetId,
                $found->url,
                $found->projectId,
            ))->getOrElse(Optional::create()),
        ]);

        return new Some($notificationItem);
    }

    /**
     * The items the actor may see, in order: each target's links read once for all the receipts that name it.
     *
     * @param  list<NotificationReceipt>  $receipts
     * @return array<string, NotificationItem> by receipt id
     */
    public function itemsOf(array $receipts): array
    {
        $links = $this->targetLinks($receipts);

        $items = [];

        foreach ($receipts as $receipt) {
            $this->itemOf($receipt, $links)->forAll(function (NotificationItem $item) use (&$items, $receipt): void {
                $items[$receipt->id] = $item;
            });
        }

        return $items;
    }

    private function before(string|null $cursor, NotificationScope $scope): int|null
    {
        if ($cursor === null) {
            return null;
        }

        return NotificationCursor::read($cursor, $scope->id)->beforeSequence;
    }

    private function nextCursor(bool $hasOlder, NotificationScope $scope, NotificationReceipt|false $last): string|null
    {
        if ($this->hasNoOlderPage($hasOlder, $last)) {
            return null;
        }

        return NotificationCursor::at($scope->id, $last->sequence)->text();
    }

    /**
     * @param  list<NotificationReceipt>  $receipts
     * @return array<string, array<int|string, NotificationLink>>
     */
    private function targetLinks(array $receipts): array
    {
        $idsByKey = [];

        foreach ($receipts as $receipt) {
            $occurrence = $receipt->asResource()->occurrence->resolve();
            $idsByKey[$occurrence->targetKey][] = $occurrence->targetId;
        }

        $links = [];

        foreach ($idsByKey as $key => $ids) {
            $uniqueIds = array_unique($ids);
            $targetIds = array_values($uniqueIds);
            $links[$key] = $this->targets->resolverFor($key)->linksFor($targetIds);
        }

        return $links;
    }

    /**
     * @param  \PhpOption\Option<*>  $link
     */
    private function shouldHideReceipt(
        NotificationReceipt $receipt,
        Option $link,
        NotificationTargetQuery $resolver,
    ): bool {
        return $receipt->isHidden() || ($link->isEmpty() && ! $resolver->disclosesMissing());
    }

    /**
     * @phpstan-assert-if-false !=false $last
     */
    private function hasNoOlderPage(bool $hasOlder, NotificationReceipt|false $last): bool
    {
        return ! $hasOlder || $last === false;
    }
}
