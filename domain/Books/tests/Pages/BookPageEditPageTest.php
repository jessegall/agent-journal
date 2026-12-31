<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Pages;

use Domain\Books\Http\Pages\BookPageEditPage;
use Domain\Books\Models\BookPage;
use Domain\Books\Tests\Support\SeedsBooks;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BookPageEditPage::class)]
final class BookPageEditPageTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_the_text_is_saved_on_the_place_where_it_is_read(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots');
        $shown = $this->get("{$page->address()}/edit");

        $shown->assertInertia(static fn (AssertableInertia $opened) => $opened
            ->where('pageState.panel', 'edit')
            ->where('text.body', self::TEXT)
            ->where('text.titleName', 'title')
            ->etc());

        $this->post($shown->inertiaProps('textAddress.saveHref'), [
            'title' => 'Free slots',
            'body' => 'It fits.',
            'textVersion' => 1,
        ])->assertRedirect();

        $saved = BookPage::query()->findOrFail($page->id);

        $this->assertSame('Free slots', $saved->title);
        $this->assertSame('It fits.', $saved->writtenBody());
    }
}
