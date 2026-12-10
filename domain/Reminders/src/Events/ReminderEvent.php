<?php

declare(strict_types=1);

namespace Domain\Reminders\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact about reminders: every event of that subject implements it, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface ReminderEvent extends Event
{
    public string $reminderId { get; }
}
