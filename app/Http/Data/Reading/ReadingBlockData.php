<?php

declare(strict_types=1);

namespace App\Http\Data\Reading;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One block of the text of a reading page: safe HTML, a note that stands apart, a piece that folds, or one code example
 * in one or more languages.
 */
#[TypeScript]
final class ReadingBlockData extends JournalData
{
    /**
     * @param  Option<string>  $html
     * @param  Option<string>  $note  the note as safe HTML
     * @param  Option<ReadingFoldData>  $fold
     * @param  list<ReadingCodeData>  $codes  the same example in each language
     */
    public function __construct(
        public readonly Option $html = new None(),
        public readonly Option $note = new None(),
        public readonly Option $fold = new None(),
        #[DataCollectionOf(ReadingCodeData::class)]
        public readonly array $codes = [],
    ) {}
}
