<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Docker\Data\VolumeInspectionData;

/**
 * A volume of a deleted project with the fingerprint of the contents its owner agreed to lose.
 */
final class LeftoverVolumeData extends JournalData
{
    public function __construct(
        public readonly VolumeInspectionData $volume,
        public readonly string $agreedFingerprint,
    ) {}
}
