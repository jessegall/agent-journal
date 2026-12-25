<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use Domain\Books\Commands\DeleteBookChapter\DeleteBookChapterCommand;
use Domain\Books\Events\BookChapterDeleted;
use Domain\Books\Events\BookPageDeleted;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteBookChapterCommand::class)]
final class DeleteBookChapterTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_chapter_goes_with_its_pages_and_the_others_stay(): void
    {
        $this->actor();
        $book = $this->book();
        $this->page($book, 'A booking', 'When a slot is free');
        $this->page($book, 'The workbench', 'The board');
        $this->recordEvents();

        $this->dispatch(new DeleteBookChapterCommand($book->id, $this->chapterId($book, 'A booking')));

        $this->assertSame(['The workbench' => ['The board']], $this->contentsOf($book));
        $this->assertRaised(BookPageDeleted::class);
        $this->assertRaised(BookChapterDeleted::class);
    }
}
