<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use Domain\Books\Commands\DeleteBookChapter\DeleteBookChapterCommand;
use Domain\Books\Events\BookChapterDeleted;
use Domain\Books\Events\BookPagesDeleted;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteBookChapterCommand::class)]
final class DeleteBookChapterTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsBooks;

    public function test_a_chapter_goes_with_its_pages_and_the_others_stay(): void
    {
        $this->actor();

        $book = $this->book();

        $this->page($book, 'Bookings', 'Slots');
        $this->page($book, 'Workbench', 'Board');

        $this->recordEvents();

        $this->dispatch(new DeleteBookChapterCommand($book->id, $this->chapterId($book, 'Bookings')));

        $this->assertSame(['Workbench' => ['Board']], $this->contentsOf($book));
        $this->assertRaised(BookPagesDeleted::class);
        $this->assertRaised(BookChapterDeleted::class);
    }

    public function test_a_chapter_of_ten_pages_asks_no_more_than_one_of_two(): void
    {
        $this->actor();

        $book = $this->book();

        array_map(fn (int $number): mixed => $this->page($book, 'Bookings', "Slots {$number}"), range(1, 2));
        array_map(fn (int $number): mixed => $this->page($book, 'Workbench', "Board {$number}"), range(1, 10));

        $small = new DeleteBookChapterCommand($book->id, $this->chapterId($book, 'Bookings'));
        $large = new DeleteBookChapterCommand($book->id, $this->chapterId($book, 'Workbench'));

        $two = $this->questionsOf(fn (): mixed => $this->dispatch($small));

        $this->assertCount(count($two), $this->questionsOf(fn (): mixed => $this->dispatch($large)));
    }
}
