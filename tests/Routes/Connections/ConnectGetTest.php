<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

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
    public function test_the_page_is_headed_with_its_count_and_back_to_the_local_page_that_opened_it(): void
    {
        $this->journal->owner()->installProfiles();
        config(['journal.agents.server_origin' => 'https://journal.example.com']);

        $this->actingAs($this->journal->ownerUser())
            ->get(route('connections.connect', ['return' => '/settings?section=connections']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('layout/DeclaredLayout')
                ->where('page.status', 'ready')
                ->where('page.data.root.children.0.style', 'page-head')
                ->where('page.data.root.children.0.children.1.key', 'count')
                ->where('page.data.root.children.0.children.2.action.href', '/settings?section=connections')
                ->where('page.data.root.children.1.style', 'settings-page')
                ->missing('page.data.shown'));
    }

    public function test_another_sites_address_or_none_gives_no_back(): void
    {
        $this->journal->owner()->installProfiles();
        config(['journal.agents.server_origin' => 'https://journal.example.com']);

        foreach (['https://elsewhere.example', '//elsewhere.example', '/\\elsewhere.example', ''] as $asked) {
            $this->actingAs($this->journal->ownerUser())
                ->get(route('connections.connect', $asked === '' ? [] : ['return' => $asked]))
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page->has('page.data.root.children.0.children', 2));
        }
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->hiddenFrom('Member');
    }
}
