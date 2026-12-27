<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Pages;

use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Http\Pages\BookPageRevisionPage;
use Domain\Books\Tests\Support\SeedsBooks;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BookPageRevisionPage::class)]
final class BookPageRevisionPageTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_an_earlier_version_shows_what_changed_and_can_be_restored(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots');

        $this->dispatch(new UpdateBookPageCommand($page->id, UpdateBookPageData::new(body: 'It fits.'), true));

        $this->get("{$page->address()}/revisions/2")->assertInertia(static fn (AssertableInertia $shown) => $shown
            ->where('text.body', 'It fits.')
            ->where('text.previousBody', self::TEXT)
            ->has('text.primaryAction.href')
            ->etc());
    }

    public function test_a_version_the_page_never_had_leads_to_the_page(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $page = $this->page($this->book(), 'Bookings', 'Slots');

        $this->get("{$page->address()}/revisions/9")->assertRedirect($page->address());
    }
}
