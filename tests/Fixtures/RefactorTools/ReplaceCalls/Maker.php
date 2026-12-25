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

    public function lookedUp(): Book
    {
        $shelf = $this->make(Shelf::class);

        return $shelf->create('Letters');
    }

    public function stillRead(): string
    {
        $shelf = $this->make(Shelf::class);

        $shelf->create('Letters');

        return $shelf->titleOf('letters');
    }

    private function make(string $class): Shelf
    {
        return new $class();
    }

    private function keep(NewShelf $shelf): Book
    {
        return new Book();
    }
}
