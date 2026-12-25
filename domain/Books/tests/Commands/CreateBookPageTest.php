<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Books\Commands\CreateBookPage\CreateBookPageCommand;
use Domain\Books\Data\CreateBookPageData;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Events\BookPageCreated;
use Domain\Books\Exceptions\BookRefused;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateBookPageCommand::class)]
final class CreateBookPageTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_a_page_comes_at_the_end_or_after_the_one_that_is_named(): void
    {
        $this->actor();
        $book = $this->book();
        $first = $this->page($book, 'A booking', 'From call to pick-up');
        $this->page($book, 'A booking', 'Changes');
        $this->recordEvents();

        $this->dispatch(new CreateBookPageCommand(
            $book->id,
            $first->chapter_id,
            CreateBookPageData::new('Repairs'),
            new Some($first->id),
        ));

        $this->assertSame(['From call to pick-up', 'Repairs', 'Changes'], $this->contentsOf($book)['A booking']);
        $this->assertRaised(BookPageCreated::class);
    }

    public function test_a_page_with_a_text_is_written_and_one_without_is_planned(): void
    {
        $this->actor();
        $book = $this->book();
        $chapterId = $this->chapterId($book, 'A booking');

        $written = $this->page($book, 'A booking', 'Changes');
        $planned = $this->dispatch(new CreateBookPageCommand($book->id, $chapterId, CreateBookPageData::new('Repairs')));
        $outlined = $this->dispatch(new CreateBookPageCommand(
            $book->id,
            $chapterId,
            CreateBookPageData::new('The till', "What it asks.\n\n## Money", BookPageStatus::Planned),
        ));

        $this->assertSame(BookPageStatus::Written, $written->status);
        $this->assertSame(BookPageStatus::Planned, $planned->status);
        $this->assertSame(BookPageStatus::Planned, $outlined->status);
    }

    public function test_a_place_after_a_page_of_another_chapter_is_refused(): void
    {
        $this->actor();
        $book = $this->book();
        $page = $this->page($book, 'A booking', 'Changes');

        $this->expectException(BookRefused::class);

        $this->dispatch(new CreateBookPageCommand(
            $book->id,
            $this->chapterId($book, 'The workbench'),
            CreateBookPageData::new('The board'),
            new Some($page->id),
        ));
    }
}
