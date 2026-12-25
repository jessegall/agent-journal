<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use Domain\Books\Commands\UpdateBookChapter\UpdateBookChapterCommand;
use Domain\Books\Data\BookChapterData;
use Domain\Books\Events\BookChapterUpdated;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateBookChapterCommand::class)]
final class UpdateBookChapterTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_the_chapter_gets_the_title_and_keeps_its_pages(): void
    {
        $this->actor();
        $book = $this->book(['A booking']);
        $this->page($book, 'A booking', 'From call to pick-up');
        $this->recordEvents();

        $chapterId = $this->chapterId($book, 'A booking');
        $this->dispatch(new UpdateBookChapterCommand($book->id, $chapterId, BookChapterData::new('Bookings')));

        $this->assertSame(['Bookings' => ['From call to pick-up']], $this->contentsOf($book));
        $this->assertRaised(BookChapterUpdated::class);
    }
}
