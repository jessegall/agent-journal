<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The headings of a record's text under a title, each a link to its place, beside the text.
 */
#[TypeScript]
final class ReaderOutlineData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<OutlineEntryData>  $entries
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(OutlineEntryData::class)]
        public readonly array $entries,
    ) {}
}
