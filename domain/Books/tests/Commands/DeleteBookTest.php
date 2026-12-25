<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use Domain\Books\Commands\DeleteBook\DeleteBookCommand;
use Domain\Books\Events\BookDeleted;
use Domain\Books\Events\BookPageDeleted;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteBookCommand::class)]
final class DeleteBookTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_book_goes_with_its_pages_and_their_revisions(): void
    {
        $this->actor();
        $book = $this->book();
        $this->page($book, 'A booking', 'When a slot is free');
        $this->recordEvents();

        $this->dispatch(new DeleteBookCommand($book->id));

        foreach (['books', 'book_chapters', 'book_pages', 'book_page_revisions'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }

        $this->assertRaised(BookPageDeleted::class);
        $this->assertRaised(BookDeleted::class);
    }
}
