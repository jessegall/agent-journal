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
     * The refusal for moving a task that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('task.ended', __('tasks.refused.ended', [
            'number' => $number,
            'status' => $status,
        ]));
    }
}
