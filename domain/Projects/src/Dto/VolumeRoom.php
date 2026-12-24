<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Docker\Dto\VolumeReservation;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Exceptions\ProjectRefused;

/**
 * The room a new volume of a project gets: where it is made, what is free on that disk, and what it needs there.
 */
final class VolumeRoom extends JournalDto
{
    public function __construct(
        private readonly Installation $installation,
        private readonly DiskSpace $space,
        public readonly int $neededBytes,
    ) {}

    /**
     * The name and the disk a new volume for the purpose gets.
     */
    public function reservationFor(StoragePurpose $purpose): VolumeReservation
    {
        return $this->installation->newReservation($purpose);
    }

    /**
     * Refuses a new volume while the disk, less the bytes running work keeps, lacks what it needs.
     */
    public function assertFitsBeside(int $keptBytes): void
    {
        $missing = $this->neededBytes - ($this->space->freeBytes - $keptBytes);

        if ($missing > 0) {
            throw ProjectRefused::diskFull($missing);
        }
    }
}
