<?php

declare(strict_types=1);

namespace Domain\Reminders\Exceptions;

use RuntimeException;

/**
 * A reminder refused a change, with the refusal code a caller answers by.
 */
final class ReminderRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a reminder's title that is empty or too long.
     */
    public static function invalidTitle(string $value): self
    {
        return new self('reminder.invalid_title', "A reminder's title holds 1 to 400 characters, not \"{$value}\".");
    }

    /**
     * The refusal for moving a reminder that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('reminder.ended', "Reminder {$number} has ended; it cannot move to {$status}.");
    }
}
