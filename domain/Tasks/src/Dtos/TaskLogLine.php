<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Domain\Tasks\Data\Concerns\IncludesTaskActivity;
use Domain\Tasks\Dtos\Support\TaskActivity;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Dto;

/**
 * One line of a task's log: the run it was written in, who wrote it, its text, its place in the task's order, and
 * when.
 *
 * @deprecated
 */
final class TaskLogLine extends Dto
{
    use IncludesTaskActivity;

    public function __construct(
        #[Hidden]
        public readonly TaskActivity $activity,
        public readonly int $runNumber,
        public readonly string $text,
    ) {}
}
