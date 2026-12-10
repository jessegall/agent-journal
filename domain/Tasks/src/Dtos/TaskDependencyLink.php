<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use App\Actors\ActorReference;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * The other task of one wait, as a task's waits list it: its id, number, title and state (none when it is gone),
 * whether the wait is met, and who skipped it, when and why when it was skipped.
 *
 * @deprecated
 */
final class TaskDependencyLink extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $taskId,
        public readonly int|null $number,
        public readonly string|null $title,
        public readonly TaskStatus|null $status,
        public readonly bool $isSatisfied,
        public readonly string|null $skipReason = null,
        public readonly CarbonImmutable|null $skippedAt = null,
        public readonly ActorReference|null $skippedBy = null,
    ) {}
}
