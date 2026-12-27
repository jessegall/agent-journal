<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\RenderPageController;
use App\Http\Layouts\ReadingPageLayout;
use Illuminate\Routing\Router;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Fixtures\ReadingPages\BookPage;
use Tests\Fixtures\ReadingPages\LeafletPage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

/**
 * One screen for all that is read: it draws a page of a long book and a page that stands alone from what they give it.
 */
#[TestSubject(ReadingPageLayout::class)]
final class ReadingPageLayoutTest extends EngineTestCase
{
    use SwitchesPages;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $router = $this->domain(Router::class);

        $pages = [
            BookPage::ADDRESS.'/{page}' => BookPage::class,
            LeafletPage::ADDRESS => LeafletPage::class,
        ];

        foreach ($pages as $address => $page) {
            $router
                ->get($address, RenderPageController::class)
                ->defaults(RenderPageController::PAGE, $page)
                ->middleware(['web', 'auth']);
        }
    }

    public function test_a_page_of_a_long_book_comes_with_its_contents_counted_and_the_pages_around_it(): void
    {
        $this->actor();

        $this->get(BookPage::ADDRESS.'/7')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('reading/Index', false)
            ->where('isFullScreen', true)
            ->where('hasTopBar', false)
            ->where('back.label', 'Books')
            ->where('searchLabel', BookPage::SEARCH)
            ->has('contents.chapters', 10)
            ->where('contents.chapters.0.count', 6)
            ->where('article.title', BookPage::nameOf(7))
            ->where('article.summary', BookPage::SUMMARY)
            ->has('article.outline', 2)
            ->where('article.previous.label', BookPage::nameOf(6))
            ->where('article.next.href', BookPage::ADDRESS.'/8')
            ->missing('hitGroups'));
    }

    public function test_the_first_page_has_none_before_it_and_the_last_none_after_it(): void
    {
        $this->actor();

        $this->get(BookPage::ADDRESS.'/1')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('article.previous', null)
            ->where('article.next.label', BookPage::nameOf(2)));

        $this->get(BookPage::ADDRESS.'/60')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('article.previous.label', BookPage::nameOf(59))
            ->where('article.next', null));
    }

    public function test_a_page_that_stands_alone_has_no_contents_and_no_search(): void
    {
        $this->actor();

        $this->get(LeafletPage::ADDRESS)->assertInertia(fn (AssertableInertia $page) => $page
            ->component('reading/Index', false)
            ->where('contents', null)
            ->where('searchLabel', null)
            ->where('back', null)
            ->where('article.chapter', LeafletPage::NAME));
    }

    public function test_the_next_page_shows_without_a_reload(): void
    {
        $this->actor();

        $shown = $this->openWhole(BookPage::ADDRESS.'/7');
        $sent = $this->switchTo($shown, BookPage::ADDRESS.'/8')->assertOk()->json();
        $after = self::shownAfter($shown, $sent);
        $whole = $this->openWhole(BookPage::ADDRESS.'/8');

        $this->assertSame($shown['component'], $after['component']);
        $this->assertSame($whole['props']['article'], $after['props']['article']);
    }

    public function test_the_search_is_read_only_when_it_is_asked_for(): void
    {
        $this->actor();

        $shown = $this->openWhole(BookPage::ADDRESS.'/7');

        $this->reload($shown, 'hitGroups', BookPage::ADDRESS.'/7?words=part')
            ->assertJsonPath('props.hitGroups.0.hits.0.title', BookPage::hitTitleOf('part'));
    }
}
