<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Http\Screens\Attributes\ChildScreen;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Terminals\Dto\StartMenuTabFrame;
use Domain\Terminals\Menus\ConnectionMenu;
use Tests\Support\Attributes\TerminalMenuTest;
use Tests\Support\EngineTestCase;

#[TerminalMenuTest(ConnectionMenu::class)]
final class ConnectionMenuTest extends EngineTestCase
{
    public function test_the_tab_shows_the_connection_and_the_ways_to_connect_under_the_tabs(): void
    {
        $frame = new StartMenuTabFrame('Journal', [TerminalMenuItemData::of('project-files', 'Files')]);
        $connectionItems = [TerminalMenuItemData::of('journal', 'Journal')];
        $choiceItems = [TerminalMenuItemData::of('github', 'GitHub')];

        $screen = new ConnectionMenu($frame, $connectionItems, $choiceItems)->toMenuResponse();

        $this->assertSame('connection', $screen->key);
        $this->assertSame(ChildScreen::of(ConnectionMenu::class)->label(), $screen->title);
        $this->assertSame(['header', 'tabs', 'list', 'text', 'list', 'keys'], array_column($screen->sections, 'type'));
        $this->assertSame('connection', $screen->sections[1]->openKey);
        $this->assertSame(['journal'], array_column($screen->sections[2]->items, 'key'));
        $this->assertSame(['github'], array_column($screen->sections[4]->items, 'key'));
    }

    public function test_the_tab_has_the_keys_every_tab_has(): void
    {
        $frame = new StartMenuTabFrame('Journal', [TerminalMenuItemData::of('project-files', 'Files')]);

        $screen = new ConnectionMenu($frame, [], [])->toMenuResponse();

        $labels = [
            MenuAction::next()->hint()->label,
            MenuAction::goOn()->hint()->label,
            MenuAction::goBack()->hint()->label,
        ];

        $this->assertSame($labels, array_column($screen->sections[5]->keys, 'label'));
    }

    public function test_the_start_screen_names_the_project_beside_the_tab(): void
    {
        $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $this->assertSame($project->name, ConnectionMenu::startLine($project));
    }
}
