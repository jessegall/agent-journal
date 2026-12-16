<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Domain\Terminals\Dto\StartMenuTabFrame;
use Domain\Terminals\Menus\ProfileMenu;
use PhpOption\None;

#[TerminalMenuTest(ProfileMenu::class)]
final class ProfileMenuTest extends EngineTestCase
{
    public function test_the_tab_shows_a_paged_list_of_the_profiles_under_the_tabs(): void
    {
        $frame = StartMenuTabFrame::from(['line' => 'Journal', 'tabItems' => []]);

        $profileItems = [
            TerminalMenuItemData::of('none', 'None', Icon::Terminal, ''),
            TerminalMenuItemData::of('reviewer', 'Reviewer', Icon::Terminal, ''),
        ];

        $screen = new ProfileMenu($frame, $profileItems)->toMenuResponse();

        $this->assertSame(ProfileMenu::KEY, $screen->key);
        $this->assertSame(['header', 'tabs', 'list', 'keys'], array_column($screen->sections, 'type'));
        $this->assertSame(ProfileMenu::KEY, $screen->sections[1]->openKey);
        $this->assertSame(['none', 'reviewer'], array_column($screen->sections[2]->items, 'key'));
        $this->assertGreaterThan(0, $screen->sections[2]->pageSize);
    }

    public function test_a_start_without_a_profile_says_so_beside_the_tab(): void
    {
        $this->actor();

        $created = $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/projects/journal',
        ]));

        $project = Project::query()->findOrFail($created->id);

        $this->assertSame(__('terminals.menus.profile.none'), ProfileMenu::startLine($project, None::create()));
    }
}
