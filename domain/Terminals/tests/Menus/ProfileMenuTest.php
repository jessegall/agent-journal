<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Terminals\Dto\StartMenuTabFrame;
use Domain\Terminals\Menus\ProfileMenu;

#[TerminalMenuTest(ProfileMenu::class)]
final class ProfileMenuTest extends EngineTestCase
{
    public function test_the_tab_shows_a_paged_list_of_the_profiles_under_the_tabs(): void
    {
        $frame = new StartMenuTabFrame('Journal', [TerminalMenuItemData::of('project-files', 'Files')]);

        $profileItems = [TerminalMenuItemData::of('none', 'None'), TerminalMenuItemData::of('reviewer', 'Reviewer')];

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

        $project = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
        );

        $this->assertSame(__('terminals.menus.profile.none'), ProfileMenu::startLine($project));
    }
}
