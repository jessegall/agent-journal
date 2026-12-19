<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What a check found of each storage of a project.
 */
final class RecordStorageInspectionData extends CommandData
{
    /**
     * @param  list<StorageInspectionData>  $inspections
     */
    public function __construct(
        #[DataCollectionOf(StorageInspectionData::class)]
        public readonly array $inspections,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<StorageInspectionData>  $inspections
     * @return static
     */
    public static function new(array $inspections): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
