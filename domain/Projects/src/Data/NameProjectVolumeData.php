<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Docker\Enums\VolumePurpose;

/**
 * What the volume of a storage is for.
 */
final class NameProjectVolumeData extends JournalData
{
    public function __construct(
        public readonly VolumePurpose $purpose,
    ) {}
}
