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
     * @param  string  $total
     * @param  string  $cache  the clearable size against the limit
     * @param  list<StorageRowData>  $rows  none before the first measurement
     * @param  Option<string>  $warning  what the user needs to know when disk space is low
     */
    public function __construct(
        public readonly string $total,
        public readonly string $cache,
        #[DataCollectionOf(StorageRowData::class)]
        public readonly array $rows,
        public readonly Option $warning = new None(),
    ) {}
}
