<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Spatie\LaravelData\Dto;

/**
 * How many tasks a group holds and how many of them are not over yet, for deciding whether the group's work is done.
 */
final class TaskAssignmentCompletion extends Dto
{
    public function __construct(
        public readonly int $taskCount,
        public readonly int $unfinishedCount,
    ) {}

    /**
     * A group with no tasks is not finished; one whose every task ended, finished or cancelled, is.
     */
    public function isFinished(): bool
    {
        return $this->taskCount > 0 && $this->unfinishedCount === 0;
    }
}
