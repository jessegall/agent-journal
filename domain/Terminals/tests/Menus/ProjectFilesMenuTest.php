<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Engine\Options\Option;
use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\OpenPage;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Dto\ProjectConnection;
use Domain\Terminals\Dto\StartMenuTabFrame;
use Domain\Terminals\Menus\Actions\StartTransfer;
use Domain\Terminals\Menus\ProjectFilesMenu;

#[TerminalMenuTest(ProjectFilesMenu::class)]
final class ProjectFilesMenuTest extends EngineTestCase
{
    public function test_the_tab_reports_the_folder_and_copy_and_offers_send_get_and_the_page(): void
    {
        $screen = new ProjectFilesMenu($this->frame(), $this->connection())->toMenuResponse();

        $files = $screen->sections[3]->items;

        $this->assertSame('project-files', $screen->key);
        $this->assertSame(__('terminals.menus.project_files.title'), $screen->title);
        $this->assertSame(['header', 'tabs', 'list', 'list', 'keys'], array_column($screen->sections, 'type'));
        $this->assertSame(['folder', 'copy'], array_column($screen->sections[2]->items, 'key'));
        $this->assertSame(['send', 'get', 'page'], array_column($files, 'key'));
        $this->assertSame(new StartTransfer('send')->selection(), $files[0]->onSelect);
        $this->assertSame(new StartTransfer('get')->selection(), $files[1]->onSelect);
        $this->assertSame(new OpenPage('/projects/7')->selection(), $files[2]->onSelect);
    }

    public function test_the_report_items_carry_the_folder_and_the_state_of_the_copy(): void
    {
        $screen = new ProjectFilesMenu($this->frame(), $this->connection())->toMenuResponse();

        $this->assertFalse($screen->sections[2]->isChoosable);
        $this->assertSame('/Users/someone/journal', $screen->sections[2]->items[0]->line->get());
        $this->assertSame('Ready', $screen->sections[2]->items[1]->line->get());
    }

    public function test_the_start_screen_shows_the_state_of_the_copy_beside_the_tab(): void
    {
        $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $this->assertSame(__('projects.project_connection.no_copy'), ProjectFilesMenu::startLine($project));
    }

    /**
     * The frame every tab has.
     */
    private function frame(): StartMenuTabFrame
    {
        return new StartMenuTabFrame('Journal', [TerminalMenuItemData::of('project-files', 'Files')]);
    }

    /**
     * A linked folder with a copy that is ready.
     */
    private function connection(): ProjectConnection
    {
        return new ProjectConnection('Journal', 'Ready', '/projects/7', Option::fromValue('/Users/someone/journal'));
    }
}
