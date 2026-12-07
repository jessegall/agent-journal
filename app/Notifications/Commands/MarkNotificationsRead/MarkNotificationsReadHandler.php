<?php

declare(strict_types=1);

namespace App\Notifications\Commands\MarkNotificationsRead;

use App\Actors\ActorReference;
use App\Bus\Contracts\CommandHandler;
use App\Notifications\Dtos\NotificationReceiptReference;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Dtos\NotificationWatermark;
use App\Notifications\Exceptions\NotificationUnavailable;
use App\Notifications\Models\NotificationReceipt;
use App\Notifications\Models\NotificationScope;
use App\Notifications\NotificationReceiptService;
use Carbon\CarbonImmutable;
use Closure;
use PhpOption\Option;

/**
 * Marks the selected receipts of the actor read now; a batch up to a watermark answers whether every one is done.
 */
final readonly class MarkNotificationsReadHandler implements CommandHandler
{
    public function __construct(private NotificationReceiptService $receipts) {}

    /**
     * @throws NotificationUnavailable
     */
    public function handle(MarkNotificationsReadCommand $command): bool
    {
        $selection = $command->selection;

        $actor = $command->actor();

        $now = CarbonImmutable::now();

        if ($this->isNotificationWatermark($selection)) {
            return $this->receipts->markAllThrough($actor, $selection->through, $now);
        }

        $receipt = $this->receiptFor($actor, $selection);

        $this->receipts->markRead($receipt, $now);

        return true;
    }

    private function receiptFor(ActorReference $actor, NotificationReceiptReference|NotificationTarget $selection): NotificationReceipt
    {
        return $this->receipts->ownedBy($actor, fn (NotificationScope $scope): Option => $this->receiptIn($scope, $selection));
    }

    /**
     * What finds the selection's receipt in a scope of the actor.
     *
     * @return Closure(NotificationScope): Option<NotificationReceipt>
     */
    private function receiptFinder(NotificationReceiptReference|NotificationTarget $selection): Closure
    {
        return fn (NotificationScope $scope): Option => $this->receiptIn($scope, $selection);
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
