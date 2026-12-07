<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Actors\ActorReference;
use App\Notifications\Contracts\NotificationDelivery as NotificationDeliveryContract;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Enums\NotificationMutationType;
use App\Notifications\Enums\NotificationSourceType;
use App\Notifications\Models\NotificationOccurrence;
use App\Notifications\Models\NotificationScope;
use App\Resolvers\Notifications\NotificationOccurrenceResolver;
use App\Resolvers\Notifications\NotificationScopeResolver;

/**
 * Records one occurrence and one receipt for each distinct recipient, inside the caller's transaction. A replay of
 * the same occurrence key changes nothing. Scopes are locked in one stable order, so two deliveries never deadlock,
 * and each new receipt appends its change to the scope's log under the same lock.
 */
final readonly class NotificationDelivery implements NotificationDeliveryContract
{
    public function __construct(private NotificationScopeKeyFactory $scopes) {}

    /**
     * @param  list<ActorReference>  $recipients
     */
    public function deliver(
        string $occurrenceKey,
        NotificationSourceType $source,
        NotificationTarget $target,
        array $recipients,
    ): void {
        $delivered = NotificationOccurrenceResolver::keyed($occurrenceKey)->optional()->resolve();

        if ($delivered->isDefined()) {
            return;
        }

        $occurrence = NotificationOccurrence::create($occurrenceKey, $source, $target);

        foreach ($this->inLockOrder($recipients) as [$key, $recipient]) {
            $this->deliverReceipt($occurrence, $key, $recipient);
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

    private function deliverReceipt(NotificationOccurrence $occurrence, string $key, ActorReference $recipient): void
    {
        $existing = NotificationScopeResolver::for($key, $recipient)->locked()->optional()->resolve();
        $scope = $existing->getOrCall(fn (): NotificationScope => NotificationScope::create($key, $recipient));
        $receipt = $occurrence->createNotificationReceipt($scope);

        $scope->addReceipt();
        $scope->createNotificationChange($receipt, NotificationMutationType::Create);
    }
}
