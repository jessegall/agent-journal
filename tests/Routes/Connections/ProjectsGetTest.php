<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Agents\Enums\ProjectAccess;
use App\Http\Controllers\Connections\ProjectsController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('GET', 'connections.projects')]
final class ProjectsGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_the_projects_and_reads_the_one_shown_with_its_agents(): void
    {
        $journal = $this->journal->owner()->installProfiles()->project('Docs')->project('Shop')
            ->idleAgent('Reader', project: 'Shop')->idleAgent('Writer');
        $shop = $journal->projectCalled('Shop');

        $this->actingAs($journal->ownerUser())->get(route('connections.projects', ['shown' => $shop->id]))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProjectsController::PAGE)
                ->where('shown.project.id', $shop->id)
                ->where('shown.assigned.agents.0.name', 'Reader')
                ->where('shown.assigned.agents.0.line', ProjectAccess::Writable->label())
                ->where('shown.others.agents.0.name', 'Writer')
                ->has('shown.places')
                ->etc(),
        );
    }

    public function test_the_page_links_a_project_in_the_connected_projects_section_of_settings(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProjectsController::PAGE)
                ->where('linkProjectUrl', route('settings.settings', ['section' => 'connected_projects'], false))
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member')->project('Docs')->project('Shop')->idleAgent('Reader', project: 'Shop');

        return RouteCall::as(Caller::User)
            ->query(['project' => $journal->projectCalled('Docs')->id, 'shown' => $journal->projectCalled('Shop')->id])
            ->hiddenFrom('Member');
    }
}
