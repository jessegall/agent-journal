<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Http\Controllers\Connections\ConnectPagesController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens Connected projects; a user the page is hidden from is refused.
 */
#[TestsRoute('GET', 'connections.connect')]
final class ConnectGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_the_connections_and_the_local_page_that_opened_it(): void
    {
        $this->journal->owner()->installProfiles();
        config(['journal.agents.server_origin' => 'https://journal.example.com']);

        $this->actingAs($this->journal->ownerUser())
            ->get(route('connections.connect', ['return' => '/settings?section=connections']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(ConnectPagesController::CONNECT_PAGE)
                ->where('returnAddress', '/settings?section=connections')
                ->has('connections.projects.bindings.rows'));
    }

    public function test_another_sites_address_or_none_gives_no_back(): void
    {
        $this->journal->owner()->installProfiles();
        config(['journal.agents.server_origin' => 'https://journal.example.com']);

        foreach (['https://elsewhere.example', '//elsewhere.example', '/\\elsewhere.example', ''] as $asked) {
            $this->actingAs($this->journal->ownerUser())
                ->get(route('connections.connect', $asked === '' ? [] : ['return' => $asked]))
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page->where('returnAddress', '')->etc());
        }
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->hiddenFrom('Member');
    }
}
