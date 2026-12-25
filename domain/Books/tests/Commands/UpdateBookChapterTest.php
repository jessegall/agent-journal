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

        $book = $this->book(['Bookings']);

        $this->page($book, 'Bookings', 'Steps');

        $this->recordEvents();

        $chapterId = $this->chapterId($book, 'Bookings');

        $this->dispatch(new UpdateBookChapterCommand($book->id, $chapterId, BookChapterData::new('Orders')));

        $this->assertSame(['Orders' => ['Steps']], $this->contentsOf($book));
        $this->assertRaised(BookChapterUpdated::class);
    }
}
