<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use App\Deprecated\Http\Layouts\Projects\ProjectsPageLayout;
use App\Deprecated\Http\Requests\Connections\ProjectsRequest;
use App\Deprecated\Http\View\Projects\LinkedFolderSection;
use App\Deprecated\Http\View\Projects\ProjectAgentItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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
            fn (AssertableInertia $page) => $page->component(ProjectsPageLayout::COMPONENT)
                ->where('frame.title', 'Projects')
                ->where('frame.actions.primary.label', 'Add project')
                ->where('frame.actions.primary.dialog', 'add-project')
                ->where('selectedKey', $shop->id)
                ->where('project.project.id', $shop->id)
                ->where('assignedAgents.pager.page', 1)
                ->where('otherAgents.pager.page', 1)
                ->where('worktrees.pager.page', 1)
                ->where('assignedAgents.agents.0.name', 'Reader')
                ->where('assignedAgents.agents.0.line', ProjectAgentItem::SCRATCH_LINE)
                ->where('projectFolder', null)
                ->etc(),
        );
    }

    public function test_a_reload_of_the_worktrees_brings_only_the_worktrees(): void
    {
        $journal = $this->journal->owner()->installProfiles()->project('Shop')->idleAgent('Reader', project: 'Shop');
        $shop = $journal->projectCalled('Shop');

        $this->actingAs($journal->ownerUser())->get(route('connections.project', ['project' => $shop->id]))->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly('worktrees', fn (AssertableInertia $reload) => $reload
                ->where('worktrees.pager.page', 1)
                ->missingAll(['project', 'assignedAgents', 'otherAgents', 'projectFolder'])
                ->etc()),
        );
    }

    public function test_a_reload_of_the_assigned_agents_leaves_out_the_worktrees(): void
    {
        $journal = $this->journal->owner()->installProfiles()->project('Shop')->idleAgent('Reader', project: 'Shop');
        $shop = $journal->projectCalled('Shop');

        $this->actingAs($journal->ownerUser())->get(route('connections.project', ['project' => $shop->id]))->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly('assignedAgents', fn (AssertableInertia $reload) => $reload
                ->where('assignedAgents.agents.0.name', 'Reader')
                ->missingAll(['worktrees', 'otherAgents', 'project'])
                ->etc()),
        );
    }

    public function test_the_worktree_page_of_the_address_is_the_page_read(): void
    {
        $journal = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard']);
        $folder = $journal->readyFolder('orchard', 'Orchard');
        $names = array_map(fn (int $number) => "Agent {$number}", range(1, 21));

        foreach ($names as $name) {
            $journal->idleAgent($name)->agentCalled($name)->createProjectWorktree($folder);
        }

        $address = route('connections.project', [
            'project' => $folder->project_id,
            ProjectsRequest::WORKTREE_PAGE => 2,
        ]);

        $this->actingAs($journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->where('worktrees.pager.page', 2)
                ->where('worktrees.pager.lastPage', 2)
                ->has('worktrees.worktrees', 1)
                ->where('worktrees.worktrees.0.agentName', fn (string $name) => str_starts_with($name, 'Agent '))
                ->etc(),
        );
    }

    public function test_the_project_folder_is_read_for_that_project_only(): void
    {
        $journal = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard', 'books' => '/srv/books']);
        $orchard = $journal->readyFolder('orchard', 'Orchard');
        $books = $journal->readyFolder('books', 'Books');

        $this->actingAs($journal->ownerUser())->get(route('connections.project', ['project' => $orchard->project_id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('projectFolder.id', 'orchard')
                ->where('projectFolder.projectId', $orchard->project_id)
                ->where('projectFolder.machinePath', '/srv/orchard')
                ->reloadOnly('projectFolder', fn (AssertableInertia $reload) => $reload
                    ->where('projectFolder.id', 'orchard')
                    ->missingAll(['project', 'assignedAgents', 'otherAgents', 'worktrees'])
                    ->etc()));

        $this->actingAs($journal->ownerUser())->get(route('connections.project', ['project' => $books->project_id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('projectFolder.id', 'books')->etc());
    }

    public function test_a_project_without_a_folder_has_none_and_never_gets_another_projects_folder(): void
    {
        $journal = $this->journal->owner()->installProfiles()->exportFolders(['orchard' => '/srv/orchard']);
        $journal->readyFolder('orchard', 'Orchard');
        $docs = $journal->project('Docs')->projectCalled('Docs');

        $this->actingAs($journal->ownerUser())->get(route('connections.project', ['project' => $docs->id]))->assertInertia(
            fn (AssertableInertia $page) => $page->where('projectFolder', null)
                ->reloadOnly('projectFolder', fn (AssertableInertia $reload) => $reload
                    ->where('projectFolder', null)
                    ->etc()),
        );
    }

    public function test_the_selected_key_comes_from_the_address_without_reading_the_project(): void
    {
        $journal = $this->journal->owner()->installProfiles()->project('Docs')->project('Shop');
        $shop = $journal->projectCalled('Shop');
        DB::enableQueryLog();

        $this->actingAs($journal->ownerUser())->get(route('connections.project', ['project' => $shop->id]))->assertInertia(
            function (AssertableInertia $page) use ($shop) {
                $page->where('selectedKey', $shop->id)
                    ->where('results.items', fn (Collection $items) => $items->contains('key', $shop->id));
                DB::flushQueryLog();
                $page->reloadOnly('selectedKey', fn (AssertableInertia $reload) => $reload
                    ->where('selectedKey', $shop->id)
                    ->missingAll(['project', 'assignedAgents', 'otherAgents', 'worktrees', 'projectFolder'])
                    ->etc());

                $this->assertSame(0, $this->readsBoundTo($shop->id));
            },
        );
    }

    public function test_a_project_linked_from_another_machine_can_be_disconnected(): void
    {
        $journal = $this->journal->owner();
        $linked = $journal->linkedFolder('/Users/lee/tunler', 'lees-mac');

        $this->actingAs($journal->ownerUser())->get(route('connections.project', ['project' => $linked->project_id]))->assertInertia(
            fn (AssertableInertia $page) => $page->where('project.hasReadyFolder', false)
                ->where('project.isDisconnectable', true)
                ->where('project.linkedFolder.hostMachineName', 'lees-mac')
                ->where('project.linkedFolder.path', '/Users/lee/tunler')
                ->where('project.linkedFolder.line', LinkedFolderSection::LINE)
                ->etc(),
        );
    }

    /**
     * The statements since the log was last flushed that name this id, such as a read of the project.
     */
    private function readsBoundTo(string $id): int
    {
        $bindings = array_column(DB::getQueryLog(), 'bindings');

        return count(array_filter($bindings, fn (array $values) => in_array($id, $values, true)));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member')->project('Docs')->project('Shop')->idleAgent('Reader', project: 'Shop');

        return RouteCall::as(Caller::User)
            ->parameters(['project' => $journal->projectCalled('Shop')->id])
            ->hiddenFrom('Member');
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
