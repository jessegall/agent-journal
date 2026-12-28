<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use Domain\Books\Commands\DeleteBookChapter\DeleteBookChapterCommand;
use Domain\Books\Commands\DeleteBookPage\DeleteBookPageCommand;
use Domain\Books\Commands\MoveBookChapter\MoveBookChapterCommand;
use Domain\Books\Commands\PutBackBookChapter\PutBackBookChapterCommand;
use Domain\Books\Events\BookChapterPutBack;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PutBackBookChapterCommand::class)]
final class PutBackBookChapterTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_chapter_comes_back_with_the_pages_that_went_with_it(): void
    {
        $this->actor();

        $book = $this->book();
        $chapterId = $this->chapterId($book, 'Bookings');
        $changes = $this->page($book, 'Bookings', 'Changes');

        $this->page($book, 'Bookings', 'Slots');
        $this->dispatch(new DeleteBookPageCommand($changes->id));
        $this->travel(1)->minutes();
        $this->dispatch(new DeleteBookChapterCommand($book->id, $chapterId));

        $workbenchId = $this->chapterId($book, 'Workbench');
        $workbench = $this->dispatch(new MoveBookChapterCommand($book->id, $workbenchId));

        $this->assertSame(['Workbench' => []], $this->contentsOf($book));

        $this->recordEvents();
        $back = $this->dispatch(new PutBackBookChapterCommand($book->id, $chapterId));

        $this->assertSame([
            'Bookings' => ['Slots'],
            'Workbench' => [],
        ], $this->contentsOf($book));
        $this->assertSame(1, $back->position);
        $this->assertDatabaseHas('book_chapters', [
            'id' => $workbenchId,
            'position' => 2,
        ]);

        $this->assertRaised(BookChapterPutBack::class);
    }
}
