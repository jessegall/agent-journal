<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Data;

/**
 * A task as it is sent out.
 */
final class TaskResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly string $brief,
        public readonly TaskStatus $status,
        public readonly string $outcome,
    ) {}
}
