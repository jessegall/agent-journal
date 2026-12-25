<?php

declare(strict_types=1);

namespace App\Http\Data\Reading;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a search found in one part of the whole, the best first; a whole of one part has one group without a label.
 */
#[TypeScript]
final class ReadingHitGroupData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<ReadingHitData>  $hits
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(ReadingHitData::class)]
        public readonly array $hits,
    ) {}
}
