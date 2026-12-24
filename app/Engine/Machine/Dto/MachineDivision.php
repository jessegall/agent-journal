<?php

declare(strict_types=1);

namespace App\Engine\Machine\Dto;

use App\Engine\Data\JournalDto;

/**
 * What Docker may use of the machine, divided: what the journal's own services need, what stays free, and the most that
 * is left for agents and their commands.
 */
final class MachineDivision extends JournalDto
{
    public function __construct(
        public readonly int $totalBytes,
        public readonly int $serviceBytes,
        public readonly int $freeBytes,
    ) {}

    /**
     * The most agents and their commands may use together.
     */
    public function agentBytes(): int
    {
        return max(0, $this->totalBytes - $this->serviceBytes - $this->freeBytes);
    }
}
