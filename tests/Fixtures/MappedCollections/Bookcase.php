<?php

declare(strict_types=1);

namespace Tests\Fixtures\MappedCollections;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * A bookcase that maps its books by hand is listed; one that hands its books to its bookcase passes, and a list that
 * is no bookcase of values passes too.
 */
final class Bookcase extends Data
{
    /**
     * @param  list<BookcaseItem>  $items
     * @param  list<string>  $labels
     */
    public function __construct(
        #[DataCollectionOf(BookcaseItem::class)]
        public readonly array $items,
        public readonly array $labels,
    ) {}

    /**
     * @param  list<Book>  $books
     */
    public static function mappedByHand(array $books): self
    {
        return self::from(['items' => array_map(BookcaseItem::fromBook(...), $books), 'labels' => []]);
    }

    /**
     * @param  list<Book>  $books
     */
    public static function mappedInAVariable(array $books): self
    {
        $items = array_map(fn (Book $book) => BookcaseItem::fromBook($book), $books);

        return new self($items, []);
    }

    /**
     * @param  list<Book>  $books
     */
    public static function handedRaw(array $books): self
    {
        $labels = array_map(Label::fromBook(...), $books);

        return self::from(['items' => $books, 'labels' => $labels]);
    }
}
