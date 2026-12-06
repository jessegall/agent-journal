<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Actors\ActorReference;
use App\Notifications\Contracts\NotificationDelivery as NotificationDeliveryContract;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Enums\NotificationMutationType;
use App\Notifications\Enums\NotificationSourceType;
use App\Notifications\Models\NotificationChange;
use App\Notifications\Models\NotificationOccurrence;
use App\Notifications\Models\NotificationReceipt;
use App\Notifications\Models\NotificationScope;
use App\Resolvers\Notifications\NotificationScopeResolver;
use App\Support\Resolver\Attributes\Locked;

/**
 * Records one occurrence and one receipt for each distinct recipient, inside the caller's transaction. A replay of
 * the same occurrence key changes nothing. Scopes are locked in one stable order, so two deliveries never deadlock,
 * and each new receipt appends its change to the scope's log under the same lock.
 */
final readonly class NotificationDelivery implements NotificationDeliveryContract
{
    /**
     * @param  NotificationScopeResolver<NotificationScope>  $scope
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private NotificationScopeResolver $scope,

        // ----------[ Dependencies ]----------

        private NotificationScopeKeyFactory $scopes,

    ) {}

    /**
     * @param  list<ActorReference>  $recipients
     */
    public function deliver(
        string $occurrenceKey,
        NotificationSourceType $source,
        NotificationTarget $target,
        array $recipients,
    ): void {
        $occurrence = NotificationOccurrence::create($occurrenceKey, $source, $target);

        if (! $occurrence->isNew()) {
            return;
        }

        foreach ($this->inLockOrder($recipients) as [$key, $recipient]) {
            NotificationScope::create($key, $recipient);
            $scope = $this->scope->forRecipient($key, $recipient)->resolve();
            $receipt = NotificationReceipt::create($occurrence, $scope);

            if ($receipt->isNew()) {
                $scope->addReceipt();
                NotificationChange::create($scope, $receipt, NotificationMutationType::Create);
            }
        }
    }

    /**
     * Each distinct recipient with its scope key, ordered by scope key, recipient type and recipient id.
     *
     * @param  list<ActorReference>  $recipients
     * @return list<array{string, ActorReference}>
     */
    private function inLockOrder(array $recipients): array
    {
        $distinct = [];

        foreach ($recipients as $recipient) {
            $key = $this->scopes->keyFor($recipient);

            $distinct["{$key}\0{$recipient->type}\0{$recipient->id}"] = [
                $key,
                $recipient,
            ];
        }

        ksort($distinct, SORT_STRING);

        return array_values($distinct);
    }
}
