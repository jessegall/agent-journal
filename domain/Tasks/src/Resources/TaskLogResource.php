<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use Spatie\LaravelData\Data;

/**
 * A task's log line as it is sent out.
 */
final class TaskLogResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $taskId,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $text,
        public readonly bool $isImportant,
    ) {}
}
