<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Collection;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * A shelf that maps its titles into items by hand, which its #[DataCollectionOf] already does.
 */
final class BookCollection extends Data
{
    /** @param list<Book> $items */
    public function __construct(
        #[DataCollectionOf(Book::class)]
        public readonly array $items,
    ) {}

    /** @param list<string> $titles */
    public static function mappedByHand(array $titles): self
    {
        return self::from(['items' => array_map(Book::fromTitle(...), $titles)]);
    }
}
