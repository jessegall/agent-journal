<?php

declare(strict_types=1);

namespace App\Notifications\Contracts;

use App\Actors\ActorReference;
use App\Notifications\Dtos\NotificationTarget;

/**
 * Settles a target's receipts as read history once the work behind them ended. HideNotificationReceipts takes them from a recipient that lost the target.
 */
interface NotificationService
{
    /**
     * Marks the recipient's receipts that lead to the target read, keeping them as history with no outstanding count.
     */
    public function settle(NotificationTarget $target, ActorReference $recipient): void;
}
