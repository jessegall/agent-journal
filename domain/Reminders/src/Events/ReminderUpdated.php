<?php

declare(strict_types=1);

namespace Domain\Reminders\Events;

/**
 * A reminder changed.
 */
final readonly class ReminderUpdated implements ReminderEvent
{
    public function __construct(public string $reminderId, public int $number) {}
}
