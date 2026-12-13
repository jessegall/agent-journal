<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * Every volume of the installation that needs a look.
 */
final class RecordUnusedVolumesData extends JournalData
{
    /**
     * @param  list<UnusedVolumeData>  $volumes
     */
    public function __construct(
        #[DataCollectionOf(UnusedVolumeData::class)]
        public readonly array $volumes,
    ) {}
}
