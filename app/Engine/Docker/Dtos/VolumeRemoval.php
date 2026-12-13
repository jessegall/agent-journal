<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Exceptions\VolumeRefused;

/**
 * A volume the journal made and may delete, by the facts it saved about it when it made it.
 */
final class VolumeRemoval extends JournalDto
{
    public function __construct(public readonly VolumeInspectionData $volume) {}

    /**
     * Refuses a volume of that name that is not the one the facts describe, such as one made again by someone else.
     */
    public function assertSame(VolumeInspection $found): void
    {
        $isSame = $found->createdAt === $this->volume->createdAt && $found->hasLabels($this->volume->labels);

        if (! $isSame) {
            throw VolumeRefused::notMadeBy($found->name);
        }
    }
}
