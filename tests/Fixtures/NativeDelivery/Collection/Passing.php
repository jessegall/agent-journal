<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Collection;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * A shelf handed its raw titles, which its #[DataCollectionOf] builds into items.
 */
final class Passing extends Data
{
    /** @param list<Book> $items */
    public function __construct(
        #[DataCollectionOf(Book::class)]
        public readonly array $items,
    ) {}

    /** @param list<string> $titles */
    public static function ofTitles(array $titles): self
    {
        return self::from(['items' => $titles]);
    }
}
