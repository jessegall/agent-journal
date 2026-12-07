<?php

declare(strict_types=1);

namespace App\Notifications\Repositories\Support;

use App\Actors\ActorReference;
use App\Notifications\Data\NotificationDestination;
use App\Notifications\Data\NotificationItem;
use App\Notifications\Data\NotificationPage;
use App\Notifications\Dtos\NotificationLink;
use App\Notifications\Exceptions\NotificationCursorInvalid;
use App\Notifications\Models\NotificationReceipt;
use App\Notifications\Models\NotificationScope;
use App\Notifications\NotificationCursor;
use App\Notifications\NotificationScopeKeyFactory;
use App\Notifications\NotificationTargetRegistry;
use App\Resolvers\Notifications\NotificationScopeResolver;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * Reads the actor's notifications newest first by sequence, twenty to a page, each target authorized again on every
 * read. The unread count is the scope's own counter, never a count of rows; hidden receipts never show.
 */
final readonly class NotificationFeed
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private NotificationScopeResolver $scope,

        // ----------[ Dependencies ]----------

        private NotificationScopeKeyFactory $scopes,
        private NotificationTargetRegistry $targets,

    ) {}

    /**
     * @throws NotificationCursorInvalid
     */
    public function page(ActorReference $actor, string|null $cursor = null): NotificationPage
    {
        return $this->scope->for($this->scopes->keyFor($actor), $actor)->optional()->resolve()
            ->map(fn (NotificationScope $scope) => $this->pageOf($scope, $cursor))
            ->getOrCall(fn () => NotificationPage::from([
                'through' => null,
                'version' => '0',
                'unread' => 0,
                'nextCursor' => null,
                'changesCursor' => null,
                'items' => [],
            ]));
    }

    private function pageOf(NotificationScope $scope, string|null $cursor = null): NotificationPage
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
            'changesCursor' => NotificationChangeReader::cursorAt($scope),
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

        $occurrence = $receipt->occurrence;
        $resolver = $this->targets->resolverFor($occurrence->target_key);
        $link = Option::fromArraysValue(Option::fromArraysValue($links, $occurrence->target_key)->getOrElse([]), $occurrence->target_id);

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
                $occurrence->target_key,
                $occurrence->target_id,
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
            $idsByKey[$receipt->occurrence->target_key][] = $receipt->occurrence->target_id;
        }

        $links = [];

        foreach ($idsByKey as $key => $ids) {
            $uniqueIds = array_unique($ids);
            $targetIds = array_values($uniqueIds);
            $links[$key] = $this->targets->resolverFor($key)->linksFor($targetIds);
        }

        return $links;
    }

    /** @param  \PhpOption\Option<*>  $link */
    private function shouldHideReceipt(
        \App\Notifications\Models\NotificationReceipt $receipt,
        \PhpOption\Option $link,
        \App\Notifications\Contracts\NotificationTargetQuery $resolver,
    ): bool
    {
        return $receipt->isHidden() || ($link->isEmpty() && ! $resolver->disclosesMissing());
    }

    /** @phpstan-assert-if-false !=false $last */
    private function hasNoOlderPage(bool $hasOlder, \App\Notifications\Models\NotificationReceipt|false $last): bool
    {
        return ! $hasOlder || $last === false;
    }
}
