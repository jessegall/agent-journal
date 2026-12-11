<?php

declare(strict_types=1);

namespace Tests\Fixtures\MethodDescriptions;

use JsonSerializable;

/**
 * A shelf whose methods are described, or not.
 */
final class Shelf implements JsonSerializable
{
    /**
     * @param  list<string>  $books
     */
    public function __construct(private array $books) {}

    /**
     * The shelf's label, as it is printed on it.
     */
    public function title(): string
    {
        return 'Shelf';
    }

    /**
     * @return string
     */
    public function label(): string
    {
        return 'A';
    }

    /**
     * @return list<string>
     */
    public function books(): array
    {
        return $this->books;
    }

    public function test_a_shelf_has_books(): void {}

    public function jsonSerialize(): array
    {
        return $this->books;
    }
}
