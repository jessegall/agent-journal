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
        return $this->keep(new NewShelf(title: 'Poems'));
    }

    public function placed(string $room): Book
    {
        return $this->keep(new NewShelf(title: 'Maps', room: $room));
    }

    public function lookedUp(): Book
    {
        return $this->keep(new NewShelf(title: 'Letters'));
    }

    public function stillRead(): string
    {
        $shelf = $this->make(Shelf::class);

        $this->keep(new NewShelf(title: 'Letters'));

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
