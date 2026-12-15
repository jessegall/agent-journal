<?php

declare(strict_types=1);

namespace Domain\Projects\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dtos\DiskSpace;

/**
 * The disk the projects reserve capacity on: its free bytes, less what running work keeps.
 */
final class DiskReservation extends JournalDto
{
    public function __construct(
        public readonly int $freeBytes,
        public readonly int $keptBytes,
    ) {}

    /**
     * The reservation on the disk with that much kept by running work.
     */
    public static function of(DiskSpace $space, int $keptBytes): self
    {
        return new self($space->freeBytes, $keptBytes);
    }

    /**
     * How many bytes the disk lacks for new work that needs these; 0 or less when it fits.
     */
    public function missingFor(int $neededBytes): int
    {
        return $neededBytes - ($this->freeBytes - $this->keptBytes);
    }
}
