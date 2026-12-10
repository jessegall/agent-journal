<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Domain\Tasks\Data\Concerns\IncludesTaskActivity;
use Domain\Tasks\Dtos\Support\TaskActivity;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Dto;

/**
 * One committed change of a task, as its history keeps it for good: the run it belonged to (none for a change outside
 * a run), who made it, the state it left and the one it entered, the exact reason or note, its place in the task's
 * order, and when.
 *
 * @deprecated
 */
final class TaskTransition extends Dto
{
    use IncludesTaskActivity;

    public function __construct(
        #[Hidden]
        public readonly TaskActivity $activity,
        public readonly int|null $runNumber,
        public readonly TaskStatus $fromStatus,
        public readonly TaskStatus $toStatus,
        public readonly string|null $text = null,
    ) {}
}
