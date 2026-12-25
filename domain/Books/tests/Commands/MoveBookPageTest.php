<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Books\Commands\MoveBookPage\MoveBookPageCommand;
use Domain\Books\Events\BookPageMoved;
use Domain\Books\Exceptions\BookRefused;
use Domain\Books\Models\Book;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(MoveBookPageCommand::class)]
final class MoveBookPageTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_page_goes_after_the_other_one_also_in_another_chapter(): void
    {
        $this->actor();

        $book = $this->book();
        $pages = $this->threePages($book);
        $board = $this->page($book, 'Workbench', 'Board');

        $this->recordEvents();

        $this->dispatch(new MoveBookPageCommand($book->id, $pages['One'], previousId: new Some($pages['Three'])));
        $this->assertSame(['Two', 'Three', 'One'], $this->contentsOf($book)['Bookings']);

        $this->dispatch(new MoveBookPageCommand($book->id, $pages['Two'], previousId: new Some($board->id)));

        $this->assertSame(
            [
                'Bookings' => ['Three', 'One'],
                'Workbench' => ['Board', 'Two'],
            ],
            $this->contentsOf($book),
        );

        $this->assertRaised(BookPageMoved::class);
    }

    public function test_a_page_without_another_one_stands_first_in_its_own_or_the_named_chapter(): void
    {
        $this->actor();

        $book = $this->book();
        $pages = $this->threePages($book);

        $this->page($book, 'Workbench', 'Board');

        $this->dispatch(new MoveBookPageCommand($book->id, $pages['Three']));
        $this->assertSame(['Three', 'One', 'Two'], $this->contentsOf($book)['Bookings']);

        $workbench = new Some($this->chapterId($book, 'Workbench'));

        $this->dispatch(new MoveBookPageCommand($book->id, $pages['One'], $workbench));

        $this->assertSame(['One', 'Board'], $this->contentsOf($book)['Workbench']);
    }

    public function test_a_page_of_another_book_is_refused(): void
    {
        $this->actor();

        $book = $this->book();
        $page = $this->page($this->book(), 'Bookings', 'Elsewhere');

        $this->expectException(BookRefused::class);

        $this->dispatch(new MoveBookPageCommand($book->id, $page->id));
    }

    /**
     * Three pages in the first chapter; their ids by their titles.
     *
     * @return array<string, string>
     */
    private function threePages(Book $book): array
    {
        $ids = [];

        foreach (['One', 'Two', 'Three'] as $title) {
            $ids[$title] = $this->page($book, 'Bookings', $title)->id;
        }

        return $ids;
    }
}
