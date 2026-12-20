<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Documents\Enums\DocumentStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A document as an agent reads it: what it is, how long it is, and the part that was asked for.
 */
final class DocumentReadingData extends JournalData
{
    /**
     * @param  int  $document  its number
     * @param  string  $title
     * @param  DocumentStatus  $status
     * @param  int  $lineCount
     * @param  Option<string>  $abstract
     * @param  Option<int>  $fromLine  the first line of the text
     * @param  Option<int>  $toLine  the last line of the text
     * @param  Option<string>  $text  the lines that were asked for
     * @param  list<DocumentChapterData>  $chapters  the chapters, when they were asked for
     */
    public function __construct(
        public readonly int $document,
        public readonly string $title,
        public readonly DocumentStatus $status,
        public readonly int $lineCount,
        public readonly Option $abstract,
        public readonly Option $fromLine,
        public readonly Option $toLine,
        public readonly Option $text,
        #[DataCollectionOf(DocumentChapterData::class)]
        public readonly array $chapters,
    ) {}
}
