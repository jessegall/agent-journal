<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Commands\DeliverNotification;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Notifications\Commands\OpenNotificationScope\OpenNotificationScopeCommand;
use App\Deprecated\Notifications\Dtos\NotificationTarget;
use App\Deprecated\Notifications\Enums\NotificationMutationType;
use App\Deprecated\Notifications\Models\NotificationOccurrence;
use App\Deprecated\Notifications\NotificationScopeKeyFactory;
use App\Deprecated\Resolvers\Notifications\NotificationOccurrenceResolver;
use App\Deprecated\Resolvers\Notifications\NotificationScopeResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Generator;
use PhpOption\Option;
use App\Deprecated\Notifications\Commands\DeliverNotification\DeliverNotificationCommand;

/**
 * Records the occurrence and gives each distinct recipient one receipt of it in the recipient's scope, the scopes
 * opened in key, type and id order.
 *
 * @deprecated
 */
#[Atomic]
final readonly class DeliverNotificationHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  NotificationOccurrenceResolver<Option<NotificationOccurrence>>  $occurrence
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private NotificationOccurrenceResolver $occurrence,

        // ----------[ Dependencies ]----------

        private NotificationScopeKeyFactory $scopes,

    ) {}

    /**
     * @return Generator<int, OpenNotificationScopeCommand, mixed, void>
     */
    public function handle(DeliverNotificationCommand $command): Generator
    {
        if ($this->occurrence->keyed($command->occurrenceKey)->exists()) {
            return;
        }

        $target = NotificationTarget::of($command->target);
        $occurrence = NotificationOccurrence::create($command->occurrenceKey, $command->source, $target);

        foreach ($this->inLockOrder($command->recipients) as [$key, $recipient]) {
            $opened = yield from $this->childResult(new OpenNotificationScopeCommand($recipient, $key));

            $this->deliverReceipt($occurrence, $opened->id);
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

    /**
     * Gives the scope one receipt of the occurrence and records the change for the recipient's views.
     */
    private function deliverReceipt(NotificationOccurrence $occurrence, string $scopeId): void
    {
        $scope = NotificationScopeResolver::one($scopeId)->locked()->resolve();
        $receipt = $occurrence->createNotificationReceipt($scope);

        $scope->addReceipt();
        $scope->createNotificationChange($receipt, NotificationMutationType::Create);
    }
}
