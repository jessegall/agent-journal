<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Http\Controllers\Connections\ProjectsController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the Projects page at its link address: the connected projects and the switch for projects on other
 * machines beside the list; a user the page is hidden from is refused.
 */
#[TestsRoute('GET', 'connections.projects.link')]
final class ProjectsLinkGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_the_connected_projects_and_the_other_machines_switch_off(): void
    {
        $this->journal->owner()->installProfiles();
        config(['journal.agents.server_origin' => 'https://journal.example.com']);

        $this->actingAs($this->journal->ownerUser())
            ->get(route('connections.projects.link'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(ProjectsController::PAGE)
                ->has('connections.projects.bindings.rows')
                ->where('remoteProjects.key', 'remote_projects')
                ->where('remoteProjects.group', 'connected_projects')
                ->where('remoteProjects.isOn', false)
                ->where('shown', null)
                ->missing('connections.refusal')
                ->etc());
    }

    public function test_the_connected_projects_are_read_again_when_the_viewers_page_changes(): void
    {
        $this->journal->owner()->installProfiles();

        $page = $this->actingAs($this->journal->ownerUser())
            ->get(route('connections.projects.link'))
            ->viewData('page');

        $this->assertArrayHasKey('connections', $page['liveProps'] ?? []);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->hiddenFrom('Member');
    }
}
