<?php

declare(strict_types=1);

namespace Tests\Fixtures\WritesOutsideHandlers;

final readonly class ShelfStore
{
    public function __construct(
        private Bus $commands,
        private BookStore $books,
    ) {}

    public function createShelf(string $label): mixed
    {
        return $this->commands->dispatch(new CreateShelfCommand($label));
    }

    public function createShelfWithBook(string $label, string $title): void
    {
        $this->commands->dispatch(new CreateShelfCommand($label));
        $this->books->createBook($title);
    }

    public function createBooks(array $titles): void
    {
        foreach ($titles as $title) {
            $this->books->createBook($title);
        }
    }

    public function shelfOf(string $title): mixed
    {
        return $this->books->findBook($title);
    }
}
