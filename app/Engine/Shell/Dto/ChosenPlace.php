<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;

/**
 * The place a new process goes to, under the key of the source that gave it.
 */
final class ChosenPlace extends JournalDto
{
    public function __construct(
        public readonly string $key,
        public readonly string $line,
        public readonly string $machineId,
    ) {}
}
