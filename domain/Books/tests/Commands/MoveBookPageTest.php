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
        $board = $this->page($book, 'The workbench', 'The board');
        $this->recordEvents();

        $this->dispatch(new MoveBookPageCommand($book->id, $pages['One'], previousId: new Some($pages['Three'])));
        $this->assertSame(['Two', 'Three', 'One'], $this->contentsOf($book)['A booking']);

        $this->dispatch(new MoveBookPageCommand($book->id, $pages['Two'], previousId: new Some($board->id)));
        $this->assertSame(
            ['A booking' => ['Three', 'One'], 'The workbench' => ['The board', 'Two']],
            $this->contentsOf($book),
        );

        $this->assertRaised(BookPageMoved::class);
    }

    public function test_a_page_without_another_one_stands_first_in_its_own_or_the_named_chapter(): void
    {
        $this->actor();
        $book = $this->book();
        $pages = $this->threePages($book);
        $this->page($book, 'The workbench', 'The board');

        $this->dispatch(new MoveBookPageCommand($book->id, $pages['Three']));
        $this->assertSame(['Three', 'One', 'Two'], $this->contentsOf($book)['A booking']);

        $workbench = new Some($this->chapterId($book, 'The workbench'));
        $this->dispatch(new MoveBookPageCommand($book->id, $pages['One'], $workbench));
        $this->assertSame(['One', 'The board'], $this->contentsOf($book)['The workbench']);
    }

    public function test_a_page_of_another_book_is_refused(): void
    {
        $this->actor();
        $book = $this->book();
        $page = $this->page($this->book(), 'A booking', 'Elsewhere');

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
            $ids[$title] = $this->page($book, 'A booking', $title)->id;
        }

        return $ids;
    }
}
