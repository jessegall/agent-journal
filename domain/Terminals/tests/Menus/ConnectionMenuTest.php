<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\Next;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Domain\Terminals\Dto\StartMenuTabFrame;
use Domain\Terminals\Menus\ConnectionMenu;
use PhpOption\None;

#[TerminalMenuTest(ConnectionMenu::class)]
final class ConnectionMenuTest extends EngineTestCase
{
    public function test_the_tab_shows_the_connection_and_the_ways_to_connect_under_the_tabs(): void
    {
        $frame = StartMenuTabFrame::from(['line' => 'Journal', 'tabItems' => []]);
        $connectionItems = [TerminalMenuItemData::of('journal', 'Journal', Icon::Terminal, '')];
        $choiceItems = [TerminalMenuItemData::of('github', 'GitHub', Icon::Terminal, '')];

        $screen = new ConnectionMenu($frame, $connectionItems, $choiceItems)->toMenuResponse();

        $this->assertSame('connection', $screen->key);
        $this->assertSame(ConnectionMenu::label(), $screen->title);
        $this->assertSame(['header', 'tabs', 'list', 'text', 'list', 'keys'], array_column($screen->sections, 'type'));
        $this->assertSame('connection', $screen->sections[1]->openKey);
        $this->assertSame(['journal'], array_column($screen->sections[2]->items, 'key'));
        $this->assertSame(['github'], array_column($screen->sections[4]->items, 'key'));
    }

    public function test_the_tab_has_the_keys_every_tab_has(): void
    {
        $frame = StartMenuTabFrame::from(['line' => 'Journal', 'tabItems' => []]);

        $screen = new ConnectionMenu($frame, [], [])->toMenuResponse();

        $labels = [
            new Next()->label(),
            new GoOn()->label(),
            new GoBack()->label(),
        ];

        $this->assertSame($labels, array_column($screen->sections[5]->keys, 'label'));
    }

    public function test_the_start_screen_names_the_project_beside_the_tab(): void
    {
        $this->actor();

        $created = $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/projects/journal',
        ]));

        $project = Project::query()->findOrFail($created->id);

        $this->assertSame($project->name, ConnectionMenu::startLine($project, None::create()));
    }
}
