<?php

declare(strict_types=1);

namespace Domain\Reminders\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a reminder is refused.
 */
final class ReminderRefused extends DomainRefusal
{
    /**
     * The refusal for a reminder's title that is empty or too long.
     */
    public static function invalidTitle(string $value): self
    {
        return new self('reminder.invalid_title', "A reminder's title holds 1 to 400 characters, not \"{$value}\".", 'title');
    }

    /**
     * The refusal for moving a reminder that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('reminder.ended', "Reminder {$number} has ended; it cannot move to {$status}.");
    }
}
