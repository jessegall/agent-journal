<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Enums\StoragePurpose;

/**
 * What the volume of a storage is for.
 */
final class NameProjectVolumeData extends JournalData
{
    public function __construct(
        public readonly StoragePurpose $purpose,
    ) {}
}
