<?php

declare(strict_types=1);

namespace Domain\Reminders\Events;

/**
 * A reminder was deleted.
 */
final readonly class ReminderDeleted implements ReminderEvent
{
    public function __construct(public string $reminderId, public int $number) {}
}
