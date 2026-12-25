<?php

declare(strict_types=1);

namespace App\Http\Data\Reading;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\OutlineEntryData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The page that is read: the chapter it stands in, its title, the line that sums it up, its text and headings, and the
 * pages that belong to it.
 */
#[TypeScript]
final class ReadingArticleData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<ReadingBlockData>  $blocks
     * @param  list<OutlineEntryData>  $outline
     * @param  Option<string>  $chapter
     * @param  Option<string>  $summary  the line that sums it up, as safe HTML
     * @param  list<ReadingLinkData>  $related
     * @param  Option<ReadingLinkData>  $previous
     * @param  Option<ReadingLinkData>  $next
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ReadingBlockData::class)]
        public readonly array $blocks,
        #[DataCollectionOf(OutlineEntryData::class)]
        public readonly array $outline,
        public readonly Option $chapter = new None(),
        public readonly Option $summary = new None(),
        #[DataCollectionOf(ReadingLinkData::class)]
        public readonly array $related = [],
        public readonly Option $previous = new None(),
        public readonly Option $next = new None(),
    ) {}
}
