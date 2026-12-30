<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Pages;

use App\Engine\Records\RecordReference;
use Domain\Books\Http\Pages\BookPageCommentsPage;
use Domain\Books\Tests\Support\SeedsBooks;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BookPageCommentsPage::class)]
final class BookPageCommentsPageTest extends EngineTestCase
{
    use SeedsBooks;

    public function test_the_comments_stand_beside_the_page_with_how_many_there_are(): void
    {
        $this->actor();

        $page = $this->page($this->book(), 'Bookings', 'Slots');

        $data = CreateCommentData::new('Really?', RecordReference::of($page)->toText(), 'fits');

        $this->dispatch(new CreateCommentCommand($data));

        $this->get("{$page->address()}/comments")->assertInertia(static fn (AssertableInertia $shown) => $shown
            ->where('pageState.panel', 'comments')
            ->where('pageState.href', $page->address())
            ->where('recordComments.textPart.count', 1)
            ->where('recordComments.textPart.comments.comments.0.quote', 'fits')
            ->where('article.title', 'Slots')
            ->etc());
    }
}
