<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Actors\ActorReference;
use App\Bus\Results\ResultFrameFactory;
use App\Messages\Events\NotificationsCancelled;
use App\Notifications\Contracts\NotificationService as NotificationServiceContract;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Enums\NotificationSourceType;
use App\Notifications\Models\NotificationReceipt;
use App\Notifications\Models\NotificationScope;
use App\Resolvers\Notifications\NotificationReceiptResolver;
use App\Resolvers\Notifications\NotificationScopeResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * The notifications other areas send: delivery through NotificationDelivery, and a target's receipts withdrawn or
 * settled one by one through NotificationReceiptService, so every change holds its scope's lock.
 */
final readonly class NotificationService implements NotificationServiceContract
{
    /**
     * The most receipts of one target a recipient holds: one per occurrence, and a target has few.
     */
    private const int RECEIPTS_PER_TARGET_LIMIT = 50;

    public function __construct(
        private NotificationDelivery $delivery,
        private NotificationReceiptService $receipts,
        private NotificationScopeKeyFactory $scopes,
        private ResultFrameFactory $replies,
        #[Resolver]
        private NotificationScopeResolver $notificationScopeResolver,
        #[Resolver]
        private NotificationReceiptResolver $notificationReceiptResolver,
    ) {}

    public function deliver(
        string $occurrenceKey,
        NotificationSourceType $source,
        NotificationTarget $target,
        array $recipients,
    ): void {
        $this->delivery->deliver($occurrenceKey, $source, $target, $recipients);
    }

    public function cancel(NotificationTarget $target, ActorReference $recipient): void
    {
        $at = CarbonImmutable::now();
        $hidden = false;

        foreach ($this->receiptsOf($target, $recipient) as $receipt) {
            $hidden = $this->receipts->hide($receipt, $at) || $hidden;
        }

        if ($hidden) {
            $this->replies->afterCommit(new NotificationsCancelled($recipient));
        }
    }

    public function cancelTargets(string $targetType, Builder $ids, ActorReference $recipient, int $limit): int
    {
        $scope = $this->notificationScopeResolver->for($this->scopes->keyFor($recipient), $recipient)->optional()->resolve();

        if ($scope->isEmpty()) {
            return 0;
        }

        $receipts = $this->notificationReceiptResolver->visibleWithTargetIn($scope->get()->id, $targetType, $ids, $limit)->resolve();
        $at = CarbonImmutable::now();

        foreach ($receipts as $receipt) {
            $this->receipts->hide($receipt, $at);
        }

        if ($receipts !== []) {
            $this->replies->afterCommit(new NotificationsCancelled($recipient));
        }

        return count($receipts);
    }

    public function settle(NotificationTarget $target, ActorReference $recipient): void
    {
        $at = CarbonImmutable::now();

        foreach ($this->receiptsOf($target, $recipient) as $receipt) {
            $this->receipts->markRead($receipt, $at);
        }
    }

    /**
     * @return list<NotificationReceipt>
     */
    private function receiptsOf(NotificationTarget $target, ActorReference $recipient): array
    {
        $scopeKey = $this->scopes->keyFor($recipient);
        $scope = $this->notificationScopeResolver->for($scopeKey, $recipient)->optional()->resolve();

        return $scope->map(fn (NotificationScope $scope) => $this->receiptsInScope($scope, $target))->getOrElse([]);
    }

    /**
     * @return list<NotificationReceipt>
     */
    private function receiptsInScope(NotificationScope $scope, NotificationTarget $target): array
    {
        $receipts = $this->notificationReceiptResolver->allForTarget(
            $scope->id,
            $target->key,
            $target->id,
            self::RECEIPTS_PER_TARGET_LIMIT,
        );

        return array_values($receipts->many()->resolve()->all());
    }
}
