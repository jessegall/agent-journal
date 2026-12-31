<?php

declare(strict_types=1);

namespace Domain\Tasks\Examples;

use App\Engine\Data\JournalDto;
use Carbon\CarbonImmutable;

/**
 * A line in the log of a made-up task.
 */
final class ExampleTaskLog extends JournalDto
{
    public function __construct(
        public readonly string $key,
        public readonly CarbonImmutable $writtenAt,
        public readonly bool $isImportant = false,
    ) {}
}
