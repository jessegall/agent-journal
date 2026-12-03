<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Messages\Events\MessageEvent;
use App\Notifications\Contracts\NotificationsMarkAllEvent;

/**
 * Marking every notification read reached the sequence given.
 */
final readonly class NotificationsMarkAllAdvanced implements MessageEvent, NotificationsMarkAllEvent
{
    public function __construct(public string $scopeId, public int $sequence) {}
}
