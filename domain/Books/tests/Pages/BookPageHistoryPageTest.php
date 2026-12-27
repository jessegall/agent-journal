<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Pages;

use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Http\Pages\BookPageHistoryPage;
use Domain\Books\Tests\Support\SeedsBooks;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BookPageHistoryPage::class)]
final class BookPageHistoryPageTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_the_versions_stand_beside_the_newest_text(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots');

        $this->dispatch(new UpdateBookPageCommand($page->id, UpdateBookPageData::new(body: 'It fits.'), true));

        $this->get("{$page->address()}/history")->assertInertia(static fn (AssertableInertia $shown) => $shown
            ->where('pageState.panel', 'history')
            ->has('versions', 2)
            ->where('versions.0.isShown', true)
            ->where('versions.1.href', "{$page->address()}/revisions/1")
            ->etc());
    }
}
