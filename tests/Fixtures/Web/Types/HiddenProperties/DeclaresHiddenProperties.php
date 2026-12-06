<?php

declare(strict_types=1);

namespace Tests\Fixtures\Web\Types\HiddenProperties;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Tests\Fixtures\Web\Types\BookData;

trait DeclaresHiddenProperties
{
    /**
     * @param  list<BookData>  $books
     */
    public function __construct(
        #[DataCollectionOf(BookData::class)]
        public readonly array $books,
    ) {}
}
