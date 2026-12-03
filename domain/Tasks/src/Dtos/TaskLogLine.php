<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One line of a task's log: the run it was written in, who wrote it, its text, its place in the task's order, and
 * when.
 */
final class TaskLogLine extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $runNumber,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $text,
        public readonly int $sequence,
        public readonly CarbonImmutable $at,
    ) {}
}
