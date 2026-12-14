<?php

declare(strict_types=1);

namespace App\Engine\Projects\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Projects\Exceptions\ScratchVolumeRefused;

/**
 * An agent's own folder as it is now: its volume, what it holds, and whether a container still uses it.
 */
final class ScratchFolder extends JournalDto
{
    public function __construct(
        public readonly VolumeInspectionData $volume,
        public readonly FolderSnapshot $snapshot,
        public readonly bool $isInUse,
    ) {}

    /**
     * Refuses a folder a container still uses, or whose files are not the ones the user agreed to lose.
     */
    public function assertDeletable(string $agreedDigest): void
    {
        if ($this->isInUse) {
            throw ScratchVolumeRefused::inUse();
        }

        $this->snapshot->assertAgreed($agreedDigest);
    }
}
