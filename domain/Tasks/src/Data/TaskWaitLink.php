<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Dto;

/**
 * The other task of one wait, as a task's waits list it: its id, number, title and state (none when it is gone),
 * whether the wait is met, and who skipped it, when and why when it was skipped.
 */
final class TaskWaitLink extends Dto
{
    public function __construct(
        public readonly string $taskId,
        public readonly int|null $number,
        public readonly string|null $title,
        public readonly TaskStatus|null $status,
        public readonly bool $isSatisfied,
        public readonly string|null $skipReason,
        public readonly CarbonImmutable|null $skippedAt,
        public readonly ActorReference|null $skippedBy,
    ) {}
}
