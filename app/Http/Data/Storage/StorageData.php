<?php

declare(strict_types=1);

namespace App\Http\Data\Storage;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the journal takes on the disk, as it was measured last.
 */
#[TypeScript]
final class StorageData extends JournalData
{
    /**
     * @param  string  $total  such as "12 GB of 30 GB"
     * @param  list<StorageRowData>  $rows  none before the first measurement
     * @param  Option<string>  $warning  what clearing could not solve
     */
    public function __construct(
        public readonly string $total,
        #[DataCollectionOf(StorageRowData::class)]
        public readonly array $rows,
        public readonly Option $warning = new None(),
    ) {}
}
