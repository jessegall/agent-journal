<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Data\Concerns\HasPreview;
use Domain\Toolkits\Enums\SelectionMode;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * A Save of a profile's kits: the version of the selection it was made from, what it does, the kits chosen, the
 * fingerprint of the review its author saw, and the number of the choice a restore applies again.
 */
final class SaveToolkitSelectionData extends JournalData
{
    use HasPreview;

    /**
     * @param  int  $version
     * @param  SelectionMode  $mode
     * @param  list<EntryReferenceData>  $chosen
     * @param  string  $preview
     * @param  int  $restoreVersion
     */
    public function __construct(
        #[Min(0)]
        public readonly int $version,
        public readonly SelectionMode $mode,
        #[Present, Max(1000), DataCollectionOf(EntryReferenceData::class)]
        public readonly array $chosen,
        #[Present]
        public readonly string $preview,
        #[Min(0)]
        public readonly int $restoreVersion = 0,
    ) {}
}
