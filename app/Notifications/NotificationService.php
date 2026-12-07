<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Actors\ActorReference;
use App\Notifications\Contracts\NotificationService as NotificationServiceContract;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Enums\NotificationSourceType;
use App\Notifications\Models\NotificationReceipt;
use App\Notifications\Models\NotificationScope;
use App\Resolvers\Notifications\NotificationScopeResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

/**
 * The notifications other areas send: delivery through NotificationDelivery, and a target's receipts withdrawn or
 * settled one by one through NotificationReceiptService, so every change holds its scope's lock.
 */
final readonly class NotificationService implements NotificationServiceContract
{
    /**
     * The most receipts of one target a recipient holds: one per occurrence, and a target has few.
     */
    public const int RECEIPTS_PER_TARGET_LIMIT = 50;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private NotificationScopeResolver $scope,

        // ----------[ Dependencies ]----------

        private NotificationDelivery $delivery,
        private NotificationReceiptService $receipts,
        private NotificationScopeKeyFactory $scopes,

    ) {}

    public function deliver(
        string $occurrenceKey,
        NotificationSourceType $source,
        NotificationTarget $target,
        array $recipients,
    ): void {
        $this->delivery->deliver($occurrenceKey, $source, $target, $recipients);
    }

    /**
     * Hides up to the limit of the recipient's visible receipts of one target type whose target id is one of these, and
     * gives how many it hid.
     *
     * @param  list<string>  $ids
     */
    public function cancelTargets(string $targetType, array $ids, ActorReference $recipient, int $limit): int
    {
        $scopeKey = $this->scopes->keyFor($recipient);
        $scope = $this->scope->for($scopeKey, $recipient)->optional()->resolve();

        if ($scope->isEmpty()) {
            return 0;
        }

        $receipts = $scope->get()->visibleReceiptsTargeting($targetType, $ids, $limit);
        $this->hideTargetReceipts($receipts);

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
        $scope = $this->scope->for($scopeKey, $recipient)->optional()->resolve();

        return $scope->map(fn (NotificationScope $scope) => $this->receiptsInScope($scope, $target))->getOrElse([]);
    }

    /**
     * @return list<NotificationReceipt>
     */
    private function receiptsInScope(NotificationScope $scope, NotificationTarget $target): array
    {
        $receipts = $scope->receiptsForSubject($target->key, $target->id, self::RECEIPTS_PER_TARGET_LIMIT);

        return array_values($receipts->all());
    }

    /** @param list<NotificationReceipt> $receipts */
    private function hideTargetReceipts(array $receipts): void
    {
        $at = CarbonImmutable::now();

        foreach ($receipts as $receipt) {
            $this->receipts->hide($receipt, $at);
        }
    }
}
