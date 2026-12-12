<?php

declare(strict_types=1);

namespace Domain\Tasks\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a task is refused.
 */
final class TaskRefused extends DomainRefusal
{
    /**
     * The refusal for a task's title that is empty or too long.
     */
    public static function invalidTitle(string $title): self
    {
        return new self('task.invalid_title', "A task's title holds 1 to 200 characters, not \"{$title}\".", 'title');
    }

    /**
     * The refusal for moving a task that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('task.ended', "Task {$number} has ended; it can only be reopened, not moved to {$status}.");
    }
}
