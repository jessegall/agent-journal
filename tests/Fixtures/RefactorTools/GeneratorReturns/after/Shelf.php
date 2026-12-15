<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\GeneratorReturns;

use Generator;

final class Shelf
{
    /**
     * The books on the shelf.
     *
     * @return Generator<mixed, string>
     */
    public function books(): Generator
    {
        yield 'Dune';

        yield 'Emma';
    }

    /**
     * The authors of the books.
     */
    public function authors(): Generator
    {
        yield from ['Herbert', 'Austen'];
    }

    /**
     * The titles, as a generator already.
     *
     * @return Generator<int, string>
     */
    public function titles(): Generator
    {
        yield 'Dune';
    }

    /**
     * The shelves, from a closure that yields on its own.
     *
     * @return iterable<callable>
     */
    public function shelves(): iterable
    {
        return [
            static function (): Generator {
                yield 'top';
            },
        ];
    }
}
