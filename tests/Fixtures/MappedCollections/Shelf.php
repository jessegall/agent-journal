<?php

declare(strict_types=1);

namespace Tests\Fixtures\MappedCollections;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * A shelf that maps its books by hand is listed; one that hands its books to its collection passes, and a list that
 * is no collection of values passes too.
 */
final class Shelf extends Data
{
    /**
     * @param  list<ShelfItem>  $items
     * @param  list<string>  $labels
     */
    public function __construct(
        #[DataCollectionOf(ShelfItem::class)]
        public readonly array $items,
        public readonly array $labels,
    ) {}

    /**
     * @param  list<Book>  $books
     */
    public static function mappedByHand(array $books): self
    {
        return self::from(['items' => array_map(ShelfItem::fromBook(...), $books), 'labels' => []]);
    }

    /**
     * @param  list<Book>  $books
     */
    public static function mappedInAVariable(array $books): self
    {
        $items = array_values(array_map(fn (Book $book) => ShelfItem::fromBook($book), $books));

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
