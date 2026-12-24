<?php

declare(strict_types=1);

namespace App\Engine\Machine\Dto;

use App\Engine\Data\JournalDto;

/**
 * The memory of the machine the journal's containers run on: all of it, and what a new program can use now.
 */
final class MachineMemory extends JournalDto
{
    public function __construct(public readonly int $totalBytes, public readonly int $availableBytes) {}
}
