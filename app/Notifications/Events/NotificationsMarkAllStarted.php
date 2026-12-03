<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Messages\Events\MessageEvent;
use App\Notifications\Contracts\NotificationsMarkAllEvent;

/**
 * Marking every notification read began, up to the sequence given.
 */
final readonly class NotificationsMarkAllStarted implements MessageEvent, NotificationsMarkAllEvent
{
    public function __construct(public string $scopeId, public int $through) {}
}
