<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;

/**
 * A priority another domain decides for a task, with the record that decides it and the line that says so.
 */
final class DecidedPriority extends JournalDto
{
    public function __construct(
        public readonly int $priority,
        public readonly string $line,
        public readonly string $decider,
        public readonly string $address,
    ) {}
}
