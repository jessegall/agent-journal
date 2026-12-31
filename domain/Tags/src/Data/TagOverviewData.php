<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A tag with its records by their sort.
 */
final class TagOverviewData extends JournalData
{
    /**
     * @param  string  $tag
     * @param  int  $total
     * @param  int  $page
     * @param  list<TaggedSortData>  $types
     */
    public function __construct(
        public readonly string $tag,
        public readonly int $total,
        public readonly int $page,
        #[DataCollectionOf(TaggedSortData::class)]
        public readonly array $types,
    ) {}
}
