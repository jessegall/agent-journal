<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Enums\VolumeFault;

/**
 * A volume that needs a look, and why.
 */
final class UnknownVolumeData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly VolumeFault $fault,
        public readonly string $madeAt,
    ) {}
}
