<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\Actions\OpenSearchMenuActionData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\PageMenu;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Pages\ProjectsIndexPage;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;

#[PageTest(ProjectsIndexPage::class)]
final class ProjectsIndexPageTest extends EngineTestCase
{
    public function test_the_projects_show_newest_number_first(): void
    {
        $this->project();

        $newest = $this->project();

        $this->get('/projects')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Projects')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    public function test_the_page_offers_a_new_project_action(): void
    {
        $this->actor();

        $this->get('/projects')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.label', __('projects.actions.label'))
            ->where('frame.actions.primary.dialog', 'projects.add'));
    }

    public function test_the_new_project_dialog_offers_each_way_to_connect_a_project(): void
    {
        $this->actor();

        $this->get('/projects')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.dialogs.0.name', 'projects.add')
            ->where('addProject.title', __('projects.add_project_dialog.title'))
            ->where('addProject.line', __('projects.add_project_dialog.line'))
            ->where('addProject.options', fn (Collection $options): bool => $options->contains('choice', 'folder')));
    }

    public function test_the_start_page_offers_each_way_to_connect_a_project(): void
    {
        $this->actor();

        $this->get('/projects')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.empty.title', __('projects.empty_notice.title'))
            ->where('landing.ways', fn (Collection $ways): bool => $ways->contains('action.href', route('projects.add.folder')))
            ->where('landing.sections', [])
            ->where('frame.actions.menu.actions.0.href', route('projects.unused-files')));
    }

    public function test_an_item_offers_its_project_s_actions_only_on_its_menu_s_reload(): void
    {
        $project = $this->project();

        $mark = "record/project:{$project->id}";

        $this->get("/projects?menuTarget={$mark}&menuOpening=first")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.contextMenu', $mark)
            ->missing('menuReply')
            ->reloadOnly('menuReply', fn (AssertableInertia $reload) => $reload
                ->where('menuReply.opening', 'first')
                ->where('menuReply.status', 'ready')
                ->where('menuReply.menu.forms', fn (Collection $forms): bool => ! $forms->contains('dialog', 'projects.connect'))
                ->where('menuReply.menu.groups.1.items.0.label', __('projects.actions.check_files'))
                ->where('menuReply.menu.groups', fn (Collection $groups): bool => $groups->last()['key'] === 'delete' && $groups->last()['items'][0]['dangerous'])));
    }

    public function test_the_page_menu_offers_the_new_project_and_search(): void
    {
        $this->actor();

        $mark = 'page/'.rawurlencode('/projects');

        $this->get("/projects?menuTarget={$mark}&menuOpening=first")->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('menuReply')
            ->reloadOnly('menuReply', fn (AssertableInertia $reload) => $reload
                ->where('menuReply.status', 'ready')
                ->where('menuReply.menu.key', PageMenu::KEY)
                ->where('menuReply.menu.subject', '/projects')
                ->where('menuReply.menu.groups.0.items.0.label', __('projects.actions.label'))
                ->where('menuReply.menu.groups', fn (Collection $groups): bool => $groups->last()['items'][0]['action']['type'] === OpenSearchMenuActionData::TYPENAME)));
    }

    public function test_a_project_s_menu_opened_on_the_page_has_the_page_menu_below_it(): void
    {
        $project = $this->project();

        $mark = "record/project:{$project->id}";

        $this->get("/projects?menuTarget={$mark}&menuOpening=first&menuPage=/projects")->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('menuReply', fn (AssertableInertia $reload) => $reload
                ->where('menuReply.menu.key', 'record')
                ->where('menuReply.menu.groups.1.items.0.label', __('projects.actions.check_files'))
                ->where('menuReply.menu.groups', fn (Collection $groups): bool => $groups->last()['key'] === MenuGroupData::DELETE)
                ->where('menuReply.menu.groups', fn (Collection $groups): bool => $groups->slice(-2, 1)->first()['items'][0]['action']['type'] === OpenSearchMenuActionData::TYPENAME)));
    }

    private function project(): ProjectResource
    {
        $this->actor();

        return $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Agent journal',
            'folder' => '/Users/someone/projects/agent-journal',
        ]));
    }
}
