<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelReads;

use PhpOption\Option;

/**
 * Reads the writer of a book by the book's id column, and what the writer wrote by it.
 */
final readonly class BookWriterReader
{
    public function __construct(private WriterStore $writers) {}

    public function writerOf(Book $book): Writer
    {
        return Writer::query()
            ->findOrFail($book->writer_id);
    }

    /**
     * @return Option<Writer>
     */
    public function lockedWriterOf(Book $book): Option
    {
        return Writer::query()->whereKey($book->writer_id)->lockForUpdate()->option();
    }

    public function booksBeside(Book $book): array
    {
        return Book::query()->forWriterId($book->writer_id)->get()->all();
    }

    public function storedWriterOf(Book $book): Writer
    {
        return $this->writers->findOrFail($book->writer_id);
    }
}
