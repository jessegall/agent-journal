<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use Domain\Books\Commands\DeleteBookPage\DeleteBookPageCommand;
use Domain\Books\Events\BookPageDeleted;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteBookPageCommand::class)]
final class DeleteBookPageTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_one_page_goes_and_the_others_stay(): void
    {
        $this->actor();

        $book = $this->book(['Bookings']);
        $page = $this->page($book, 'Bookings', 'Changes');

        $this->page($book, 'Bookings', 'Repairs');
        $this->recordEvents();

        $this->dispatch(new DeleteBookPageCommand($page->id));

        $this->assertSame(['Bookings' => ['Repairs']], $this->contentsOf($book));
        $this->assertRaised(BookPageDeleted::class);
    }
}
