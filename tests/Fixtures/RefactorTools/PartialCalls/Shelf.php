<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PartialCalls;

/**
 * A shelf whose closures only pass their parameters on to one call; closures that change a parameter, read it twice or
 * call a method on it are left.
 */
final class Shelf
{
    private int $width = 3;

    /**
     * @param  list<int>  $books
     * @return list<int>
     */
    public function sized(array $books): array
    {
        return array_map(fn (int $book): int => $this->scaled($book, $this->width), $books);
    }

    /**
     * @param  list<int>  $books
     * @return list<int>
     */
    public function doubled(array $books): array
    {
        return array_map(fn (int $book): int => $this->twice($book), $books);
    }

    /**
     * @param  list<int>  $books
     * @return list<int>
     */
    public function left(array $books): array
    {
        $grown = array_map(fn (int $book): int => $this->twice($book + 1), $books);
        $squared = array_map(fn (int $book): int => $this->scaled($book, $book), $books);

        return array_map(fn (Book $book): int => $book->pages(), $grown === $squared ? [] : []);
    }

    private function scaled(int $book, int $by): int
    {
        return $book * $by;
    }

    private function twice(int $book): int
    {
        return $book * 2;
    }
}
