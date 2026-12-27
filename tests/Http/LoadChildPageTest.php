<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Middleware\LoadChildPage;
use Override;
use Tests\Fixtures\PageFamilies\ShelfNotesPage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RoutesChildPages;
use Tests\Support\SwitchesPages;

/**
 * A page opened from another one sends what it adds, for every type of prop.
 */
#[TestSubject(LoadChildPage::class)]
final class LoadChildPageTest extends EngineTestCase
{
    use RoutesChildPages;
    use SwitchesPages;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->routeChildPages();
        $this->freezeSecond();
        $this->actor();
    }

    public function test_what_the_pages_share_stays_and_makes_the_whole_page_again(): void
    {
        $shown = $this->openWhole('/test-shelves/1');
        $whole = $this->openWhole('/test-shelves/1/notes');

        $kept = $this->assertSameFrom($shown, $whole, '/test-shelves/1/notes');

        $this->assertEqualsCanonicalizing(['live', 'once', 'list'], $kept);
    }

    public function test_the_way_back_drops_what_only_the_child_page_had(): void
    {
        $shown = $this->openWhole('/test-shelves/1/notes');
        $whole = $this->openWhole('/test-shelves/1');

        $this->assertSameFrom($shown, $whole, '/test-shelves/1');

        $dropped = $this->switchTo($shown, '/test-shelves/1')->json('props.childPage.dropped');

        $this->assertContains('notes', $dropped);
        $this->assertContains('summary', $dropped);
        $this->assertContains('details', $dropped);
    }

    public function test_another_record_keeps_nothing_of_the_one_shown(): void
    {
        $shown = $this->openWhole('/test-shelves/1');
        $whole = $this->openWhole('/test-shelves/2/notes');

        $this->assertSame([], $this->assertSameFrom($shown, $whole, '/test-shelves/2/notes'));
    }

    public function test_an_optional_prop_is_not_read_as_the_page_opens_but_when_it_is_asked_for(): void
    {
        $shown = $this->openWhole('/test-shelves/1');

        $props = $this->switchTo($shown, '/test-shelves/1/notes')->json('props');

        $this->assertArrayNotHasKey('details', $props);
        $this->assertArrayNotHasKey('optional', $props);

        $this->assertSame(['details' => 'details of 1'], $this->reloaded($shown, 'details'));
    }

    public function test_an_optional_prop_read_on_the_page_shown_is_dropped(): void
    {
        $shown = $this->openWhole('/test-shelves/1');
        $shown['props']['optional'] = 'optional of 1';
        $shown['props']['covers'] = 'covers of 1';

        $this->assertSameFrom($shown, $this->openWhole('/test-shelves/1/notes'), '/test-shelves/1/notes');
        $this->assertSameFrom($shown, $this->openWhole('/test-shelves/2'), '/test-shelves/2');
    }

    public function test_a_deferred_prop_comes_after_the_page_shows(): void
    {
        $shown = $this->openWhole('/test-shelves/1');

        $sent = $this->switchTo($shown, '/test-shelves/1/notes')->json();

        $this->assertArrayNotHasKey('summary', $sent['props']);
        $this->assertSame(['default' => ['summary']], $sent['deferredProps']);
        $this->assertSame(['summary' => 'summary of 1'], $this->reloaded($shown, 'summary'));
    }

    public function test_a_deferred_prop_of_another_record_never_shows_as_that_of_this_one(): void
    {
        $shown = $this->openWhole('/test-shelves/1/notes');
        $shown['props']['summary'] = 'summary of 1';

        $sent = $this->switchTo($shown, '/test-shelves/2/notes')->json();

        $this->assertArrayNotHasKey('summary', self::shownAfter($shown, $sent)['props']);
        $this->assertSame(['default' => ['summary']], $sent['deferredProps']);
    }

    public function test_a_list_that_grows_starts_anew_and_is_never_added_to_the_one_shown(): void
    {
        $shown = $this->openWhole('/test-shelves/1/notes');

        $sent = $this->switchTo($shown, '/test-shelves/2/notes')->json();

        $this->assertArrayNotHasKey('mergeProps', $sent);
        $this->assertTrue($sent['scrollProps']['list']['reset']);
        $this->assertTrue($sent['scrollProps']['notes']['reset']);
        $this->assertSame(['data' => ['list of 2']], $sent['props']['list']);
    }

    public function test_a_kept_list_is_left_as_far_as_the_viewer_scrolled_it(): void
    {
        $shown = $this->openWhole('/test-shelves/1');
        $shown['props']['list']['data'][] = 'an older one';
        $shown['scrollProps']['list']['currentPage'] = 2;

        $after = self::shownAfter($shown, $this->switchTo($shown, '/test-shelves/1/notes')->json());

        $this->assertSame(['list of 1', 'an older one'], $after['props']['list']['data']);
        $this->assertSame(2, $after['scrollProps']['list']['currentPage']);
    }

    public function test_a_list_still_grows_when_its_next_page_is_asked_for(): void
    {
        $shown = $this->openWhole('/test-shelves/1/notes');

        $sent = $this->reload($shown, 'notes', '/test-shelves/1/notes?page=2')->json();

        $this->assertSame(['notes.data'], $sent['mergeProps']);
    }

    public function test_lazy_plain_and_always_props_come_with_every_page(): void
    {
        $shown = $this->openWhole('/test-shelves/1');

        $props = $this->switchTo($shown, '/test-shelves/1/notes')->json('props');

        $this->assertSame('lazy of 1', $props['lazy']);
        $this->assertSame('always of 1', $props['always']);
        $this->assertSame(ShelfNotesPage::class, $props['plain']);
    }

    public function test_a_lazy_prop_stays_out_of_a_reload_that_does_not_name_it(): void
    {
        $shown = $this->openWhole('/test-shelves/1');

        $this->assertSame(['live' => 'live of 1'], $this->reloaded($shown, 'live'));
    }

    public function test_the_page_that_is_shown_is_read_anew(): void
    {
        $shown = $this->openWhole('/test-shelves/1');

        $this->assertSame([], $this->assertSameFrom($shown, $shown, '/test-shelves/1'));
    }

    public function test_an_open_dialog_does_not_come_along(): void
    {
        $shown = $this->openWhole('/test-shelves/1');
        $shown['props']['dialog'] = ['key' => 'open'];

        $this->assertSameFrom($shown, $this->openWhole('/test-shelves/1/notes'), '/test-shelves/1/notes');
    }

    public function test_an_address_that_opens_no_page_gives_the_whole_page_without_a_word_on_what_to_keep(): void
    {
        $shown = $this->openWhole('/test-shelves/1');

        foreach (['/no-page-lives-here', '', 'https://elsewhere.example/test-shelves/1'] as $address) {
            $props = $this->switchTo([...$shown, 'url' => $address], '/test-shelves/1/notes')->assertOk()->json('props');

            $this->assertArrayNotHasKey('childPage', $props);
            $this->assertSame('live of 1', $props['live']);
        }
    }

    public function test_a_visit_without_the_name_is_left_alone(): void
    {
        $props = $this->openWhole('/test-shelves/1')['props'];

        $this->assertArrayNotHasKey('childPage', $props);
        $this->assertSame('live of 1', $props['live']);
    }

    /**
     * The props of the notes page that a reload of the name gives, without those every answer has.
     *
     * @param  array<string, mixed>  $shown
     * @param  string  $name
     * @return array<string, mixed>
     */
    private function reloaded(array $shown, string $name): array
    {
        $props = $this->reload($shown, $name, '/test-shelves/1/notes')->json('props');

        return array_diff_key($props, ['errors' => true, 'always' => true]);
    }
}
