<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReadableRecord;
use App\Http\Support\SafeMarkdown;
use Illuminate\Support\Str;

/**
 * Reads how often words stand in the text of a record, as a reader sees that text.
 */
final readonly class QuotedTextReader
{
    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * How often the words stand in the record's text; none at all for a record without a text.
     */
    public function countIn(RecordReference $record, string $words): int
    {
        return $this->textOf($record)
            ->map(static fn (string $text): int => substr_count($text, $words))
            ->getOrElse(0);
    }

    /**
     * The Markdown as a reader sees it: on one line and without its marks.
     */
    public static function plainTextOf(string $markdown): string
    {
        return Str::squish(html_entity_decode(strip_tags(SafeMarkdown::htmlOf($markdown)), ENT_QUOTES | ENT_HTML5));
    }

    /**
     * The text of the record as a reader sees it; none for a record that is gone or has no text.
     *
     * @param  RecordReference  $record
     * @return Option<string>
     */
    private function textOf(RecordReference $record): Option
    {
        return $this->records->findRecord($record)
            ->filter(static fn (object $found): bool => $found instanceof ReadableRecord)
            ->map(static fn (ReadableRecord $found): RecordReaderData => $found->toRecordReader())
            ->flatMap(static fn (RecordReaderData $reader): Option => $reader->bodyMarkdown)
            ->map(self::plainTextOf(...));
    }
}
