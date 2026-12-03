<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Spatie\LaravelData\Dto;

/**
 * The two tasks of one wait: the task that waits and the task it waits on.
 */
final class TaskWaitPair extends Dto
{
    public function __construct(
        public readonly string $dependentTaskId,
        public readonly string $prerequisiteTaskId,
    ) {}
}
