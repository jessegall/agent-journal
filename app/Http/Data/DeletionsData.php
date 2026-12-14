<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What would be lost with each record of a page that can be deleted.
 */
#[TypeScript]
final class DeletionsData extends JournalData
{
    /**
     * @param  list<DeletionData>  $deletions
     */
    public function __construct(
        #[DataCollectionOf(DeletionData::class)]
        public readonly array $deletions,
    ) {}
}
