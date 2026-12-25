<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use Domain\Books\Commands\RestoreBookPage\RestoreBookPageCommand;
use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Events\BookPageRestored;
use Domain\Books\Tests\Support\SeedsBooks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RestoreBookPageCommand::class)]
final class RestoreBookPageTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_the_earlier_text_comes_back_and_the_one_it_replaces_stays_in_the_history(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots');

        $this->travel(1)->hours();
        $this->dispatch(new UpdateBookPageCommand($page->id, UpdateBookPageData::new(body: 'Now it fits.')));
        $this->recordEvents();

        $restored = $this->dispatch(new RestoreBookPageCommand($page->id, $page->findRevision(1)->get()->id));

        $this->assertSame(self::TEXT, $restored->body->get());

        $this->assertDatabaseHas('book_page_revisions', [
            'number' => 2,
            'body' => 'Now it fits.',
        ]);

        $this->assertDatabaseHas('book_page_revisions', [
            'number' => 3,
            'body' => self::TEXT,
        ]);

        $this->assertRaised(BookPageRestored::class);
    }
}
