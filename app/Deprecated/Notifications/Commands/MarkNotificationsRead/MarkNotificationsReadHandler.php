<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Commands\MarkNotificationsRead;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Notifications\Commands\ChangeNotificationReceipt\ChangeNotificationReceiptCommand;
use App\Deprecated\Notifications\Commands\ContinueMarkingNotificationsRead\ContinueMarkingNotificationsReadCommand;
use App\Deprecated\Notifications\Dtos\NotificationReceiptReference;
use App\Deprecated\Notifications\Dtos\NotificationTarget;
use App\Deprecated\Notifications\Dtos\NotificationWatermark;
use App\Deprecated\Notifications\Enums\ReceiptChange;
use App\Deprecated\Notifications\Exceptions\NotificationUnavailable;
use App\Deprecated\Notifications\Models\NotificationReceipt;
use App\Deprecated\Notifications\Models\NotificationScope;
use App\Deprecated\Notifications\NotificationScopeKeyFactory;
use App\Deprecated\Resolvers\Notifications\NotificationScopeResolver;
use App\Deprecated\Resolvers\Notifications\RecipientScopeResolver;
use Generator;
use PhpOption\Option;
use App\Deprecated\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;

// ----------[ Attributes ]----------

/**
 * @deprecated
 */
#[Atomic]

/**
 * Marks the selected receipt of the actor read, or starts a Mark all up to a watermark and marks its first batch,
 * answering whether every receipt is done.
 */
final readonly class MarkNotificationsReadHandler implements CommandHandler
{
    use InteractsWithBus;

    public function __construct(
        private NotificationScopeKeyFactory $scopes,
    ) {}

    /**
     * @return Generator<int, ChangeNotificationReceiptCommand|ContinueMarkingNotificationsReadCommand, mixed, bool>
     *
     * @throws NotificationUnavailable
     */
    public function handle(MarkNotificationsReadCommand $command): Generator
    {
        $selection = $command->selection;

        $scope = $this->scopeOf($command->actor());

        if ($this->isNotificationWatermark($selection)) {
            $this->beginMarkAll($scope, $selection->through);

            return yield from $this->childResult(new ContinueMarkingNotificationsReadCommand($scope->id));
        }

        $receipt = $this->receiptIn($scope, $selection)->getOrThrow(NotificationUnavailable::create());

        yield new ChangeNotificationReceiptCommand($scope->id, $receipt->id, ReceiptChange::MarkRead);

        return true;
    }

    /**
     * The actor's own notification scope; an actor with none has nothing to mark.
     *
     * @throws NotificationUnavailable
     */
    private function scopeOf(ActorReference $actor): NotificationScope
    {
        $key = $this->scopes->keyFor($actor);

        return RecipientScopeResolver::of($key, $actor)->resolve()->getOrThrow(NotificationUnavailable::create());
    }

    private function beginMarkAll(NotificationScope $scope, int $through): void
    {
        $locked = NotificationScopeResolver::one($scope->id)->locked()->resolve();

        $locked->beginMarkAll($through);
    }

    /**
     * The receipt the selection names in the actor's scope, if it holds one.
     *
     * @return Option<NotificationReceipt>
     */
    private function receiptIn(
        NotificationScope $scope,
        NotificationReceiptReference|NotificationTarget $selection,
    ): Option {
        if ($this->isNotificationReceiptReference($selection)) {
            return $scope->receiptWithId($selection->receiptId);
        }

        return $scope->receiptForSubject($selection->key, $selection->id);
    }

    /** @phpstan-assert-if-true NotificationWatermark $selection */
    private function isNotificationWatermark(mixed $selection): bool
    {
        return $selection instanceof NotificationWatermark;
    }

    /** @phpstan-assert-if-true NotificationReceiptReference $selection */
    private function isNotificationReceiptReference(
        NotificationReceiptReference|NotificationTarget $selection,
    ): bool {
        return $selection instanceof NotificationReceiptReference;
    }
}
