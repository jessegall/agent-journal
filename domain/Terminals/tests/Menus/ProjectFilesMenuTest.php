<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectFilters;
use Domain\Terminals\Dto\StartMenuTabFrame;
use Domain\Terminals\Menus\ProjectFilesMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectFilesMenu::class)]
final class ProjectFilesMenuTest extends EngineTestCase
{
    public function test_the_tab_reports_the_folder_and_copy_and_offers_send_get_and_the_page(): void
    {
        $project = $this->project();
        $screen = new ProjectFilesMenu($this->frame(), $project)->toMenuResponse();

        $files = $screen->sections[3]->items;

        $this->assertSame('project-files', $screen->key);
        $this->assertSame(__('terminals.menus.project_files.title'), $screen->title);
        $this->assertSame(['header', 'tabs', 'list', 'list', 'keys'], array_column($screen->sections, 'type'));
        $this->assertSame(['folder', 'copy'], array_column($screen->sections[2]->items, 'key'));
        $this->assertSame(['send', 'get', 'page'], array_column($files, 'key'));

        $this->assertEquals(
            MenuAction::item('start_transfer', ['direction' => 'send'])->selection(),
            $files[0]->onSelect,
        );

        $get = MenuAction::item('start_transfer', ['direction' => 'get']);

        $this->assertEquals($get->selection(), $files[1]->onSelect);

        $open = MenuAction::openPage(route('projects.show', $project->id));

        $this->assertEquals($open->selection(), $files[2]->onSelect);
    }

    public function test_the_start_screen_shows_the_state_of_the_copy_beside_the_tab(): void
    {
        $this->assertSame(__('projects.resource.no_copy'), ProjectFilesMenu::startLine($this->project()));
    }

    /**
     * The frame every tab has.
     */
    private function frame(): StartMenuTabFrame
    {
        return new StartMenuTabFrame('Journal', [TerminalMenuItemData::of('project-files', 'Files')]);
    }

    /**
     * A project without a copy, with its connection.
     */
    private function project(): ProjectContract
    {
        $this->actor();

        $created = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        return $this->domain(ProjectsApi::class)
            ->findMany(ProjectFilters::all()->withConnection()->only($created->id))
            ->sole();
    }
}
