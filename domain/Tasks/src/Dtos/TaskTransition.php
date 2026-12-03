<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One committed change of a task, as its history keeps it for good: the run it belonged to (none for a change outside
 * a run), who made it, the state it left and the one it entered, the exact reason or note, its place in the task's
 * order, and when.
 */
final class TaskTransition extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int|null $runNumber,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly TaskStatus $fromStatus,
        public readonly TaskStatus $toStatus,
        public readonly string|null $text,
        public readonly int $sequence,
        public readonly CarbonImmutable $at,
    ) {}
}
