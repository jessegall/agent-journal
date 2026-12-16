<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The room a new volume of a project keeps on its disk, in bytes.
 */
final class ReserveVolumeData extends JournalData
{
    public function __construct(
        #[Min(0)]
        public readonly int $neededBytes,
    ) {}
}
