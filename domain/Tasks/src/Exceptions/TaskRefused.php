<?php

declare(strict_types=1);

namespace Domain\Tasks\Exceptions;

use RuntimeException;

/**
 * A task refused a change, with the refusal code a caller answers by.
 */
final class TaskRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a task's title that is empty or too long.
     */
    public static function invalidTitle(string $title): self
    {
        return new self('task.invalid_title', "A task's title holds 1 to 200 characters, not \"{$title}\".");
    }

    /**
     * The refusal for moving a task that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('task.ended', "Task {$number} has ended; it can only be reopened, not moved to {$status}.");
    }
}
