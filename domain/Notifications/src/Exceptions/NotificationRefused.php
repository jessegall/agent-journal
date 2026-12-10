<?php

declare(strict_types=1);

namespace Domain\Notifications\Exceptions;

use RuntimeException;

/**
 * Thrown when a change to a notification is refused; it has a refusal code.
 */
final class NotificationRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a notification's title that is empty or too long.
     */
    public static function invalidTitle(string $value): self
    {
        return new self('notification.invalid_title', "A notification's title holds 1 to 200 characters, not \"{$value}\".");
    }

    /**
     * The refusal for moving a notification that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('notification.ended', "Notification {$number} has ended; it cannot move to {$status}.");
    }
}
