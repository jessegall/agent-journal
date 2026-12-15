<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Terminals\Dto\StartSettings;
use Domain\Terminals\Menus\StartMenu;

#[TerminalMenuTest(StartMenu::class)]
final class StartMenuTest extends EngineTestCase
{
    public function test_the_screen_shows_the_settings_the_start_button_and_the_keys(): void
    {
        $screen = new StartMenu($this->settings())->toMenuResponse();

        $this->assertSame('start', $screen->key);
        $this->assertSame('Journal', $screen->title);
        $this->assertSame(['program' => 'claude'], $screen->values);
        $this->assertSame(['header', 'list', 'list', 'button', 'keys'], array_column($screen->sections, 'type'));
        $this->assertSame(['program'], array_column($screen->sections[1]->items, 'key'));
        $this->assertSame(['folder'], array_column($screen->sections[2]->items, 'key'));
        $this->assertSame('start', $screen->sections[3]->key);
        $this->assertSame([new GoBack()->label()], array_column($screen->sections[4]->keys, 'label'));
    }

    public function test_the_screen_is_read_again_with_its_refresh_values(): void
    {
        $screen = new StartMenu($this->settings())->toMenuResponse();

        $this->assertSame('/terminal/menus/v1/start?program=claude', $screen->refreshAddress->get());
    }

    public function test_a_notice_stands_under_the_header(): void
    {
        $notice = PageNoticeData::of(Icon::Terminal, 'Title', 'Text');
        $settings = $this->settings()->withNotice('not-registered', $notice);

        $screen = new StartMenu($settings)->toMenuResponse();

        $this->assertSame(['header', 'notice', 'list', 'list', 'button', 'keys'], array_column($screen->sections, 'type'));
        $this->assertSame('/terminal/menus/v1/start?program=claude&notice=not-registered', $screen->refreshAddress->get());
    }

    /**
     * Settings with one choice, one folder row and a back key.
     */
    private function settings(): StartSettings
    {
        $choices = [TerminalMenuItemData::of('program', 'Program', Icon::Terminal, '')];
        $folder = [TerminalMenuItemData::of('folder', 'Folder', Icon::Terminal, '')];

        return StartSettings::from([
            'journalName' => 'Journal',
            'projectName' => 'Project',
            'choiceItems' => $choices,
            'folderItems' => $folder,
            'keys' => [new GoBack()],
            'notices' => [],
            'values' => ['program' => 'claude'],
            'refreshValues' => ['program' => 'claude'],
        ]);
    }
}
