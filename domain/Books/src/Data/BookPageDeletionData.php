<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who deleted a page of a book and when, the way to put it back, and the pages that stand close to it.
 */
#[TypeScript]
final class BookPageDeletionData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $time
     * @param  string  $putBackHref
     * @param  list<BookCoverPageData>  $nearPages
     */
    public function __construct(
        public readonly string $name,
        public readonly string $time,
        public readonly string $putBackHref,
        #[DataCollectionOf(BookCoverPageData::class)]
        public readonly array $nearPages,
    ) {}
}
