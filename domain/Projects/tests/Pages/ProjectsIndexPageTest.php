<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Docker\Dto\DiskSpace;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Menus\Actions\OpenSearchMenuActionData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\PageMenu;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\ProjectSourceType;
use Domain\Projects\Http\Dialogs\AddProjectDialog;
use Domain\Projects\Http\Dialogs\FolderProjectDialog;
use Domain\Projects\Http\Dialogs\NewProjectDialog;
use Domain\Projects\Http\Pages\ProjectsIndexPage;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;
use Domain\Projects\Tests\Support\SeedsLinks;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ProjectsIndexPage::class)]
final class ProjectsIndexPageTest extends EngineTestCase
{
    use SeedsLinks;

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

    public function test_a_project_shows_what_it_is_and_where_its_files_come_from(): void
    {
        $this->actor();

        $linked = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Shop')));
        $linkedProject = Project::query()->findOrFail($linked->id);

        $this->sendReport($linkedProject, $this->linkOf($linkedProject)->oneTimeCode()->get());

        $folder = $linkedProject->refresh()->linkedFolder()->get();

        $disk = $this->createStub(VolumeDiskReader::class);
        $disk->method('space')->willReturn(new DiskSpace(100_000_000_000, 100_000_000_000));
        $this->app->instance(VolumeDiskReader::class, $disk);

        Queue::fake();

        $this->dispatch(
            new CreateProjectCommand(
                CreateProjectData::new(name: 'hello', remote: 'https://github.com/someone/hello.git'),
            ),
        );

        $this->get('/projects')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.icon', Icon::Github->value)
            ->where('results.items.0.lineType', ProjectSourceType::Repository->label())
            ->where('results.items.0.line', 'someone/hello')
            ->where('results.items.1.icon', Icon::Laptop->value)
            ->where('results.items.1.lineType', ProjectSourceType::Machine->label())
            ->where('results.items.1.line', $folder));
    }

    public function test_the_list_reads_the_database_as_often_for_one_project_as_for_three(): void
    {
        // The first page of a process also reads the settings, which it keeps.
        $this->actor();
        $this->readsOfList();

        $this->project();

        $readsOfOne = $this->readsOfList();

        $this->project();
        $this->project();

        $this->assertSame($readsOfOne, $this->readsOfList());
    }

    public function test_the_page_offers_a_new_project_action(): void
    {
        $this->actor();

        $this->get('/projects')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.label', __('projects.actions.label'))
            ->where('frame.actions.primary.dialog.key', DialogReferenceData::to(AddProjectDialog::class)->key)
            ->missing('choice'));
    }

    public function test_the_start_page_offers_each_way_to_connect_a_project(): void
    {
        $this->actor();

        $this->get('/projects')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.empty.title', __('projects.empty_notice.title'))
            ->where(
                'landing.ways',
                fn (Collection $ways): bool => $ways->contains(
                    'action.dialog.key',
                    DialogReferenceData::to(FolderProjectDialog::class)->key,
                ),
            )
            ->where('landing.ways.0.action.dialog.key', DialogReferenceData::to(NewProjectDialog::class)->key)
            ->where('landing.sections', [])
            ->where('frame.actions.menu.actions.0.href', route('projects.unused-files')));
    }

    public function test_an_item_offers_its_project_s_actions_only_on_its_menu_s_reload(): void
    {
        $project = $this->project();

        $mark = "record/project:{$project->id}";

        $this->get(
            "/projects?menuTarget={$mark}&menuOpening=first",
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.contextMenu.mark', $mark)
            ->missing('menuReply')
            ->reloadOnly('menuReply', fn (AssertableInertia $reload) => $reload
                ->where('menuReply.opening', 'first')
                ->where('menuReply.status', 'ready')
                ->where(
                    'menuReply.menu.forms',
                    fn (Collection $forms): bool => ! $forms->contains(
                        'dialog.key',
                        DialogReferenceData::to(RequestFolderAccessCommand::class)->key,
                    ),
                )
                ->where('menuReply.menu.groups.1.items.0.label', __('projects.actions.check_files'))
                ->where(
                    'menuReply.menu.groups',
                    fn (
                        Collection $groups,
                    ): bool => $groups->last()['key'] === 'delete' && $groups->last()['items'][0]['dangerous'],
                )));
    }

    public function test_the_page_menu_offers_the_new_project_and_search(): void
    {
        $this->actor();

        $mark = 'page/'.rawurlencode('/projects');

        $this->get(
            "/projects?menuTarget={$mark}&menuOpening=first",
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('menuReply')
            ->reloadOnly('menuReply', fn (AssertableInertia $reload) => $reload
                ->where('menuReply.status', 'ready')
                ->where('menuReply.menu.key', PageMenu::KEY)
                ->where('menuReply.menu.subject', '/projects')
                ->where('menuReply.menu.groups.0.items.0.label', __('projects.actions.label'))
                ->where(
                    'menuReply.menu.groups',
                    fn (
                        Collection $groups,
                    ): bool => $groups->last()['items'][0]['action']['type'] === OpenSearchMenuActionData::TYPENAME,
                )));
    }

    public function test_a_project_s_menu_opened_on_the_page_has_the_page_menu_below_it(): void
    {
        $project = $this->project();

        $mark = "record/project:{$project->id}";

        $this->get(
            "/projects?menuTarget={$mark}&menuOpening=first&menuPage=/projects",
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('menuReply', fn (AssertableInertia $reload) => $reload
                ->where('menuReply.menu.key', 'record')
                ->where('menuReply.menu.groups.1.items.0.label', __('projects.actions.check_files'))
                ->where(
                    'menuReply.menu.groups',
                    fn (Collection $groups): bool => $groups->last()['key'] === MenuGroupData::DELETE,
                )
                ->where(
                    'menuReply.menu.groups',
                    fn (Collection $groups): bool => array_any(
                        $groups->slice(-2, 1)->first()['items'][0]['items'],
                        static fn (array $item): bool => $item['action']['type'] === OpenSearchMenuActionData::TYPENAME,
                    ),
                )));
    }

    /**
     * @return ProjectResource
     */
    private function project(): ProjectResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateProjectCommand(
                CreateProjectData::new(name: 'Agent journal', folder: '/Users/someone/projects/agent-journal'),
            ),
        );
    }

    /**
     * How often the list of projects reads the database.
     */
    private function readsOfList(): int
    {
        DB::flushQueryLog();

        DB::enableQueryLog();

        $this->get('/projects')->assertOk();

        return count(DB::getQueryLog());
    }
}
