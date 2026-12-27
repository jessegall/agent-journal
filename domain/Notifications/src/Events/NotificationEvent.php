<?php

declare(strict_types=1);

namespace Domain\Notifications\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Notifications\Models\Notification;

/**
 * Something happened to a notification.
 */
#[PlacedIn(Notification::class, 'notificationId')]
interface NotificationEvent extends BusMessage
{
    /**
     * The id of the notification the event is about.
     */
    public string $notificationId { get; }

    /**
     * The number the record goes by.
     */
    public int $number { get; }
}
