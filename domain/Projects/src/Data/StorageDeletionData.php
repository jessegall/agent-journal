<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderSectionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What would be lost with one copy or volume, in sections, and the Delete that agrees to lose exactly that.
 */
#[TypeScript]
final class StorageDeletionData extends JournalData
{
    /**
     * @param  list<ReaderSectionData>  $sections
     */
    public function __construct(
        #[Ulid]
        public readonly string $storageId,
        #[DataCollectionOf(ReaderSectionData::class)]
        public readonly array $sections,
        public readonly PageActionData $deleteAction,
    ) {}
}
