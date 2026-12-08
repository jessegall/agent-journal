<?php

declare(strict_types=1);

namespace App\Notifications\Commands\DeliverNotification;

use App\Actors\ActorReference;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Notifications\Commands\OpenNotificationScope\OpenNotificationScopeCommand;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Enums\NotificationMutationType;
use App\Notifications\Models\NotificationOccurrence;
use App\Notifications\NotificationScopeKeyFactory;
use App\Resolvers\Notifications\NotificationOccurrenceResolver;
use App\Resolvers\Notifications\NotificationScopeResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use PhpOption\Option;

/**
 * Records the occurrence and gives each distinct recipient one receipt of it in the recipient's scope, the scopes
 * opened in key, type and id order.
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

        #[Optional, Scoped(NotificationOccurrenceResolver::KEYED, 'occurrenceKey')]
        private NotificationOccurrenceResolver $occurrence,

        // ----------[ Dependencies ]----------

        private NotificationScopeKeyFactory $scopes,

    ) {}

    /**
     * @return Generator<int, OpenNotificationScopeCommand, mixed, void>
     */
    public function handle(DeliverNotificationCommand $command): Generator
    {
        if ($this->occurrence->exists()) {
            return;
        }

        $target = new NotificationTarget($command->targetKey, $command->targetId);
        $occurrence = NotificationOccurrence::create($command->occurrenceKey, $command->source, $target);

        foreach ($this->inLockOrder($command->recipients) as [$key, $recipient]) {
            $opened = yield from $this->childResult(new OpenNotificationScopeCommand($recipient, $key));

            self::deliverReceipt($occurrence, $opened->id);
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
    private static function deliverReceipt(NotificationOccurrence $occurrence, string $scopeId): void
    {
        $scope = NotificationScopeResolver::one($scopeId)->locked()->resolve();
        $receipt = $occurrence->createNotificationReceipt($scope);

        $scope->addReceipt();
        $scope->createNotificationChange($receipt, NotificationMutationType::Create);
    }
}
