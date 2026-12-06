<?php

declare(strict_types=1);

namespace Tests\Fixtures\Web\Types\CollectionProperties;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Tests\Fixtures\Web\Types\BookData;

trait DeclaresCollection
{
    /**
     * @param  list<BookData>  $books
     */
    public function __construct(
        #[DataCollectionOf(BookData::class)]
        public readonly array $books,
    ) {}
}
