<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\ReadableRecord;
use App\Http\Support\SafeMarkdown;

/**
 * Reads how often words stand in the text of a record, as a reader sees that text.
 */
final readonly class QuotedTextReader
{
    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * How often the words stand in the record's text, which is never for a record without a text; none for a record that
     * is gone or that the actor who acts now may not see.
     *
     * @param  RecordReference  $record
     * @param  string  $words
     * @return Option<int>
     */
    public function countIn(RecordReference $record, string $words): Option
    {
        return $this->records->findShownRecord($record)->map($this->countInTextOf(?, $words));
    }

    /**
     * How often the words stand in the text of the record as a reader sees it.
     */
    private function countInTextOf(RootModel $record, string $words): int
    {
        if (! $record instanceof ReadableRecord) {
            return 0;
        }

        return $record->toRecordReader()->bodyMarkdown
            ->map(SafeMarkdown::plainTextOf(...))
            ->map(substr_count(?, $words))
            ->getOrElse(0);
    }
}
