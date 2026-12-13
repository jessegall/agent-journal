<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * Every volume of the installation that needs a look.
 */
final class RecordUnknownVolumesData extends JournalData
{
    /**
     * @param  list<UnknownVolumeData>  $volumes
     */
    public function __construct(
        #[DataCollectionOf(UnknownVolumeData::class)]
        public readonly array $volumes,
    ) {}
}
