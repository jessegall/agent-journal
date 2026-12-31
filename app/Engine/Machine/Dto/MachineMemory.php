<?php

declare(strict_types=1);

namespace App\Engine\Machine\Dto;

use App\Engine\Data\JournalDto;

/**
 * The memory of the machine the journal's containers run on: all of it, what a new program can use now, and what is free
 * of the swap, where the machine puts what no program uses at the moment.
 */
final class MachineMemory extends JournalDto
{
    public function __construct(
        public readonly int $totalBytes,
        public readonly int $availableBytes,
        public readonly int $freeSwapBytes = 0,
    ) {}
}
