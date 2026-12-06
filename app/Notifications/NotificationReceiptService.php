<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Actors\ActorReference;
use App\Notifications\Enums\NotificationMutationType;
use App\Notifications\Exceptions\NotificationUnavailable;
use App\Notifications\Jobs\ContinueNotificationRead;
use App\Notifications\Models\NotificationChange;
use App\Notifications\Models\NotificationReceipt;
use App\Notifications\Models\NotificationScope;
use App\Resolvers\Notifications\NotificationReceiptResolver;
use App\Resolvers\Notifications\NotificationScopeResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Bus\Dispatcher;
use PhpOption\Option;

/**
 * Reads, hides and reveals one receipt under its scope's lock, so the scope's unread count and version follow every
 * change of the receipt: the scope is locked first, then the receipt.
 */
final readonly class NotificationReceiptService
{
    /**
     * How many receipts one Mark all batch marks in its own short transaction.
     */
    public const int MARK_ALL_BATCH = 200;

    public function __construct(
        private NotificationScopeKeyFactory $scopes,
        private Dispatcher $jobs,
        #[Resolver]
        private NotificationScopeResolver $notificationScopeResolver,
        #[Resolver]
        private NotificationReceiptResolver $notificationReceiptResolver,
    ) {}

    /**
     * The actor's own receipt that the finder picks from its scope; a receipt of another scope, or none, is refused
     * as unavailable either way.
     *
     * @param  Closure(string): Option<NotificationReceipt>  $find  given the actor's scope id
     *
     * @throws NotificationUnavailable
     */
    public function ownedBy(ActorReference $actor, Closure $find): NotificationReceipt
    {
        return $this->notificationScopeResolver->for($this->scopes->keyFor($actor), $actor)->optional()->resolve()
            ->flatMap(fn (NotificationScope $scope) => $find($scope->id))
            ->getOrThrow(NotificationUnavailable::create());
    }

    /**
     * Marks the receipt read; a second mark changes nothing and keeps the first read time.
     */
    public function markRead(NotificationReceipt $receipt, CarbonImmutable $at): bool
    {
        return $this->change($receipt, fn (NotificationReceipt $locked) => $locked->markRead($at));
    }

    /**
     * Marks the next batch of the actor's unread receipts up to the watermark read, under its scope's lock in this
     * one short transaction, and answers whether the whole Mark all is done; the scope keeps where it reached, so
     * the next batch or an interrupted run goes on from there. Receipts newer than the watermark stay unread.
     *
     * @throws NotificationUnavailable
     */
    public function markAllThrough(ActorReference $actor, int $through, CarbonImmutable $at): bool
    {
        $scope = $this->notificationScopeResolver->for($this->scopes->keyFor($actor), $actor)->optional()->resolve()
            ->map(fn (NotificationScope $found) => NotificationScopeResolver::ofId($found->id)->locked()->one()->resolve())
            ->getOrThrow(NotificationUnavailable::create());

        $scope->beginMarkAll($through);

        return $this->markBatch($scope, $at);
    }

    public function continueMarkAll(string $scopeId, CarbonImmutable $at): bool
    {
        $scope = NotificationScopeResolver::ofId($scopeId)->locked()->one()->resolve();

        return $this->markBatch($scope, $at);
    }

    public function queuePendingMarkAll(): void
    {
        foreach ($this->notificationScopeResolver->pendingMarkAllIds()->resolve() as $scopeId) {
            $this->jobs->dispatch(new ContinueNotificationRead($scopeId));
        }
    }

    private function markBatch(NotificationScope $scope, CarbonImmutable $at): bool
    {
        $through = $scope->mark_all_through;

        if ($through === null) {
            return true;
        }

        $unread = $this->notificationReceiptResolver->unreadThrough(
            $scope->id,
            $scope->mark_all_after,
            $through,
            self::MARK_ALL_BATCH,
        );

        $batch = array_values($unread->many()->resolve()->all());

        foreach ($batch as $receipt) {
            if (! $receipt->markRead($at)) {
                continue;
            }

            $scope->removeUnread();
            NotificationChange::create($scope, $receipt, NotificationMutationType::Update);
        }

        if (count($batch) < self::MARK_ALL_BATCH) {
            $scope->finishMarkAll();

            return true;
        }

        $scope->advanceMarkAll(end($batch)->sequence);
        $this->jobs->dispatch(new ContinueNotificationRead($scope->id));

        return false;
    }

    public function hide(NotificationReceipt $receipt, CarbonImmutable $at): bool
    {
        return $this->change($receipt, fn (NotificationReceipt $locked) => $locked->hide($at));
    }

    public function reveal(NotificationReceipt $receipt): bool
    {
        return $this->change($receipt, fn (NotificationReceipt $locked) => $locked->reveal());
    }

    /**
     * @param  callable(NotificationReceipt): bool  $mutation
     */
    private function change(NotificationReceipt $receipt, callable $mutation): bool
    {
        $scope = NotificationScopeResolver::ofId($receipt->scope_id)->locked()->one()->resolve();
        $locked = NotificationReceiptResolver::ofId($receipt->id)->locked()->one()->resolve();
        $wasCounted = $locked->isCounted();

        if (! $mutation($locked)) {
            return false;
        }

        $isCounted = $locked->isCounted();

        match (true) {
            $wasCounted && ! $isCounted => $scope->removeUnread(),
            ! $wasCounted && $isCounted => $scope->addUnread(),
            default => $scope->recordChange(),
        };

        NotificationChange::create(
            $scope,
            $locked,
            $locked->isHidden() ? NotificationMutationType::Remove : NotificationMutationType::Update,
        );

        return true;
    }
}
