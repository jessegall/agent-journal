<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Http\Controllers\Connections\ProjectsController;
use App\Http\View\Projects\LinkedFolderSection;
use App\Http\View\Projects\ProjectAgentRow;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens one project beside the Projects list by its own address.
 */
#[TestsRoute('GET', 'connections.project')]
final class ProjectsControllerProjectGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_the_projects_and_reads_the_one_shown_with_its_agents(): void
    {
        $journal = $this->journal->owner()->installProfiles()->project('Docs')->project('Shop')
            ->idleAgent('Reader', project: 'Shop')->idleAgent('Writer');
        $shop = $journal->projectCalled('Shop');

        $this->actingAs($journal->ownerUser())->get(route('connections.project', ['project' => $shop->id]))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProjectsController::PAGE)
                ->where('layout.title', 'Projects')
                ->where('layout.actions.primary.label', 'Add project')
                ->where('layout.actions.primary.dialog', 'add-project')
                ->where('layout.selectedKey', $shop->id)
                ->where('shown.project.id', $shop->id)
                ->where('shown.assigned.agents.0.name', 'Reader')
                ->where('shown.assigned.agents.0.line', ProjectAgentRow::SCRATCH_LINE)
                ->etc(),
        );
    }

    public function test_a_project_linked_from_another_machine_can_be_disconnected(): void
    {
        $journal = $this->journal->owner();
        $linked = $journal->linkedFolder('/Users/lee/tunler', 'lees-mac');

        $this->actingAs($journal->ownerUser())->get(route('connections.project', ['project' => $linked->project_id]))->assertInertia(
            fn (AssertableInertia $page) => $page->where('shown.hasReadyFolder', false)
                ->where('shown.isDisconnectable', true)
                ->where('shown.linkedFolder.hostMachineName', 'lees-mac')
                ->where('shown.linkedFolder.path', '/Users/lee/tunler')
                ->where('shown.linkedFolder.line', LinkedFolderSection::LINE)
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member')->project('Docs')->project('Shop')->idleAgent('Reader', project: 'Shop');

        return RouteCall::as(Caller::User)
            ->parameters(['project' => $journal->projectCalled('Shop')->id])
            ->hiddenFrom('Member');
    }
}
