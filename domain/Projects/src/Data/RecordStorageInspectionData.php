<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What a check found of each storage of a project.
 */
final class RecordStorageInspectionData extends JournalData
{
    /**
     * @param  list<StorageInspectionData>  $inspections
     */
    public function __construct(
        #[DataCollectionOf(StorageInspectionData::class)]
        public readonly array $inspections,
    ) {}
}
