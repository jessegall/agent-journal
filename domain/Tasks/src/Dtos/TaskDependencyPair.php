<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * The two tasks of one wait: the task that waits and the task it waits on.
 */
final class TaskDependencyPair extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $dependentTaskId,
        #[Ulid]
        public readonly string $prerequisiteTaskId,
    ) {}
}
