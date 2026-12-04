<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Http\Controllers\Connections\ProjectsController;
use App\Http\Events\PageChanged;
use App\Http\View\Projects\LinkedFolderSection;
use App\Http\View\Projects\ProjectAgentRow;
use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('GET', 'connections.projects')]
final class ProjectsControllerProjectsGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_the_projects_and_reads_the_one_shown_with_its_agents(): void
    {
        $journal = $this->journal->owner()->installProfiles()->project('Docs')->project('Shop')
            ->idleAgent('Reader', project: 'Shop')->idleAgent('Writer');
        $shop = $journal->projectCalled('Shop');

        $this->actingAs($journal->ownerUser())->get(route('connections.projects', ['shown' => $shop->id]))->assertInertia(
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

        $this->actingAs($journal->ownerUser())->get(route('connections.projects', ['shown' => $linked->project_id]))->assertInertia(
            fn (AssertableInertia $page) => $page->where('shown.hasReadyFolder', false)
                ->where('shown.isDisconnectable', true)
                ->where('shown.linkedFolder.hostMachineName', 'lees-mac')
                ->where('shown.linkedFolder.path', '/Users/lee/tunler')
                ->where('shown.linkedFolder.line', LinkedFolderSection::LINE)
                ->etc(),
        );
    }

    public function test_the_page_sends_the_folders_waiting_for_the_updater_and_its_refusal(): void
    {
        $journal = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])
            ->askFolders(['orchard' => '/srv/orchard', 'books' => '/home/lee/books'])
            ->refuseAskedFolders('books is no directory');

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProjectsController::PAGE)
                ->where('exports.0.id', 'orchard')
                ->where('exports.0.isBound', true)
                ->where('exports.1.id', 'books')
                ->where('exports.1.isBound', false)
                ->has('exports', 2)
                ->where('exportRefusal', 'books is no directory')
                ->etc(),
        );
    }

    public function test_a_connected_folder_is_named_for_its_project_and_another_for_its_path(): void
    {
        $journal = $this->journal->owner()->exportFolders(['clone-shop-2' => '/srv/clone-shop-2', 'notes' => '/srv/notes']);
        $journal->readyFolder('clone-shop-2', 'shop');

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProjectsController::PAGE)
                ->where('exports.0.name', 'shop')
                ->where('exports.1.name', 'notes')
                ->etc(),
        );
    }

    public function test_the_page_sends_the_owners_open_folder_request_and_where_the_journal_runs(): void
    {
        $journal = $this->journal->owner();
        $attemptId = $journal->asOwner(new IssueProjectExportAttemptCommand('digest-1', 'shop'));

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProjectsController::PAGE)
                ->where('exportAttempt.id', $attemptId)
                ->where('exportAttempt.status', 'waiting')
                ->where('exportAttempt.folderName', 'shop')
                ->missing('exportAttempt.codeDigest')
                ->where('installation.isHosted', false)
                ->etc(),
        )->assertViewHas(
            'page',
            fn (array $page) => in_array(
                PageChanged::NAME,
                $page['liveProps']['exportAttempt']['listeners'][0]['events'],
                true,
            ),
        );
    }

    public function test_without_the_integrations_domain_github_is_not_connected_and_offers_nowhere_to_connect(): void
    {
        $journal = $this->journal->owner();

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('githubAccount.isConnected', false)->missing('githubAccount.connectHref')->etc(),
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
