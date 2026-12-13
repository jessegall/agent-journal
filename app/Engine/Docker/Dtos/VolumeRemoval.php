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
        if (! $this->isSame($found)) {
            throw VolumeRefused::notMadeBy($found->name);
        }
    }

    /**
     * Whether the volume found under the name is the one the facts describe.
     */
    public function isSame(VolumeInspection $found): bool
    {
        return $found->createdAt === $this->volume->createdAt && $found->hasLabels($this->volume->labels);
    }
}
