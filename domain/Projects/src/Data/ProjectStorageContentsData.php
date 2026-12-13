<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What would be lost with each copy or volume of a project that can be deleted.
 */
#[TypeScript]
final class ProjectStorageContentsData extends JournalData
{
    /**
     * @param  list<StorageDeletionData>  $storages
     */
    public function __construct(
        #[DataCollectionOf(StorageDeletionData::class)]
        public readonly array $storages,
    ) {}
}
