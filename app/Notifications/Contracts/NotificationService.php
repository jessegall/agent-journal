<?php

declare(strict_types=1);

namespace App\Notifications\Contracts;

use App\Actors\ActorReference;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Enums\NotificationSourceType;

/**
 * Notifies recipients of committed business events inside the caller's transaction: one occurrence per key and one
 * receipt per distinct recipient, a replay of the key changing nothing; and settles a target's receipts as read history
 * once the work behind them ended. HideNotificationReceipts takes them from a recipient that lost the target.
 */
interface NotificationService
{
    /**
     * @param  list<ActorReference>  $recipients
     */
    public function deliver(
        string $occurrenceKey,
        NotificationSourceType $source,
        NotificationTarget $target,
        array $recipients,
    ): void;

    /**
     * Marks the recipient's receipts that lead to the target read, keeping them as history with no outstanding count.
     */
    public function settle(NotificationTarget $target, ActorReference $recipient): void;
}
