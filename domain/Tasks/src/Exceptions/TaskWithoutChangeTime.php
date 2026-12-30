<?php

declare(strict_types=1);

namespace Domain\Tasks\Exceptions;

use ValueError;

/**
 * Thrown when a task has no time of its last change.
 */
final class TaskWithoutChangeTime extends ValueError
{
    /**
     * The task has no timestamp.
     */
    public static function onSave(): self
    {
        return new self('A task needs a timestamp for its last change.');
    }
}
