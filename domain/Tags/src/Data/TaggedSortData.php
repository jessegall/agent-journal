<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The records of one sort that carry a tag.
 */
final class TaggedSortData extends JournalData
{
    /**
     * @param  string  $type
     * @param  int  $total
     * @param  list<TaggedRecordData>  $records
     */
    public function __construct(
        public readonly string $type,
        public readonly int $total,
        #[DataCollectionOf(TaggedRecordData::class)]
        public readonly array $records,
    ) {}
}
