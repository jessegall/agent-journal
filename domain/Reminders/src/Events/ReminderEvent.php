<?php

declare(strict_types=1);

namespace Domain\Reminders\Events;

use App\States\Contracts\Events\Event;
use Domain\Reminders\ReminderEntity;

/**
 * A fact about reminders: every event of that subject implements it, so a listener typed on it receives them all.
 */
interface ReminderEvent extends Event, ReminderEntity
{
    public string $reminderId { get; }
}
