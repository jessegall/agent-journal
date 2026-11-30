<?php

declare(strict_types=1);

namespace Tests\Routes\Web;

use App\Http\Windows\ActivityWindow;
use App\Http\Windows\ActivityWindowBuilder;
use App\Web\Creation\WindowFactory;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the activity feed; a user the page is hidden from is refused.
 */
#[TestsRoute('GET', 'web.activity')]
final class ActivityGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_activity_pane_links_to_the_full_feed(): void
    {
        $this->journal->owner();
        $factory = new WindowFactory($this->app);
        $factory->register(ActivityWindow::class, ActivityWindowBuilder::class);

        $pane = $factory->create(ActivityWindow::class, Request::create('/'))->props;

        $this->assertCount(0, $pane->items);
        $this->assertSame(route('web.activity', absolute: false), $pane->fullUrl);
    }

    public function test_activity_is_a_declared_page_of_one_feed_part(): void
    {
        $this->journal->owner()->installProfiles();

        $this->actingAs($this->journal->ownerUser())->get(route('web.activity'))->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('layout/DeclaredLayout')
                ->where('page.status', 'ready')
                ->where('page.data.root.style', 'full')
                ->where('page.data.root.children.0.native.renderer', 'web:web/pages/web/ActivityFeedPart')
                ->has('page.data.root.children.0.native.props.events')
                ->missing('page.data.shown'),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)->hiddenFrom('Member');
    }
}
