<?php

declare(strict_types=1);

namespace App\Engine\Machine\Dto;

use App\Engine\Data\JournalDto;

/**
 * The memory of a computer as a terminal on it reports it: all of it, and whether the computer is short of it.
 */
final class ReportedMemory extends JournalDto
{
    public function __construct(public readonly int $totalBytes, public readonly bool $isShort) {}
}
