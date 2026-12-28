<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use Domain\Books\Commands\DeleteBookChapter\DeleteBookChapterCommand;
use Domain\Books\Commands\DeleteBookPage\DeleteBookPageCommand;
use Domain\Books\Commands\MoveBookPage\MoveBookPageCommand;
use Domain\Books\Commands\PutBackBookPage\PutBackBookPageCommand;
use Domain\Books\Events\BookPagePutBack;
use Domain\Books\Exceptions\BookRefused;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PutBackBookPageCommand::class)]
final class PutBackBookPageTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_deleted_page_stands_where_it_stood_with_its_text(): void
    {
        $this->actor();

        $book = $this->book(['Bookings']);
        $page = $this->page($book, 'Bookings', 'Slots');

        $repairs = $this->page($book, 'Bookings', 'Repairs');
        $this->dispatch(new DeleteBookPageCommand($page->id));

        $repairs = $this->dispatch(new MoveBookPageCommand($book->id, $repairs->id));

        $this->assertSame(['Bookings' => ['Repairs']], $this->contentsOf($book));

        $this->recordEvents();

        $back = $this->dispatch(new PutBackBookPageCommand($book->id, $page->id));

        $this->assertSame(self::TEXT, $back->body->get());
        $this->assertSame(['Bookings' => ['Slots', 'Repairs']], $this->contentsOf($book));
        $this->assertSame(1, $back->position);
        $this->assertDatabaseHas('book_pages', [
            'id' => $repairs->id,
            'position' => 2,
        ]);
        $this->assertRaised(BookPagePutBack::class);
    }

    public function test_a_page_of_a_deleted_chapter_comes_back_with_its_chapter_alone(): void
    {
        $this->actor();

        $book = $this->book(['Bookings']);
        $page = $this->page($book, 'Bookings', 'Slots');

        $this->page($book, 'Bookings', 'Repairs');

        $this->dispatch(new DeleteBookChapterCommand($book->id, $this->chapterId($book, 'Bookings')));
        $this->dispatch(new PutBackBookPageCommand($book->id, $page->id));

        $this->assertSame(['Bookings' => ['Slots']], $this->contentsOf($book));
    }

    public function test_a_page_of_another_book_is_refused(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots');

        $this->expectException(BookRefused::class);

        $this->dispatch(new PutBackBookPageCommand($this->book()->id, $page->id));
    }
}
