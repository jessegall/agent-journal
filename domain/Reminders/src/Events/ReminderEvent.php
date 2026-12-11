<?php

declare(strict_types=1);

namespace Domain\Reminders\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a reminder.
 */
interface ReminderEvent extends BusMessage
{
    /**
     * The number the record goes by.
     */
    public int $number { get; }

    /**
     * The id of the reminder the event is about.
     */
    public string $reminderId { get; }
}
