<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReplaceCalls;

use Tests\Fixtures\RefactorTools\ReplaceCalls\Support\Book;
use Tests\Fixtures\RefactorTools\ReplaceCalls\Support\NewShelf;
use Tests\Fixtures\RefactorTools\ReplaceCalls\Support\Shelf;

final readonly class Maker
{
    public function __construct(private Shelf $shelf) {}

    public function plain(): Book
    {
        return $this->shelf->create('Poems');
    }

    public function placed(string $room): Book
    {
        return $this->shelf->create(room: $room, title: 'Maps');
    }

    private function keep(NewShelf $shelf): Book
    {
        return new Book();
    }
}
