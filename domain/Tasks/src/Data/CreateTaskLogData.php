<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Spatie\LaravelData\Data;

/**
 * A new log line: its text, and whether the work differs from what the task asked.
 */
final class CreateTaskLogData extends Data
{
    public function __construct(
        public readonly string $text,
        public readonly bool $isImportant = false,
    ) {}
}
