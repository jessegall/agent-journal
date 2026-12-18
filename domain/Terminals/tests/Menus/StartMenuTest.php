<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Enums\MenuRole;
use Domain\Terminals\Dto\StartSettings;
use Domain\Terminals\Enums\StartNotice;
use Domain\Terminals\Menus\StartMenu;

#[TerminalMenuTest(StartMenu::class)]
final class StartMenuTest extends EngineTestCase
{
    public function test_the_screen_shows_the_settings_the_start_button_and_the_keys(): void
    {
        $screen = new StartMenu($this->settings())->toMenuResponse();

        $this->assertSame('start', $screen->key);
        $this->assertSame('Journal', $screen->title);
        $this->assertSame(['program' => 'claude', 'name' => 'Work'], $screen->values);
        $this->assertSame(['header', 'list', 'field', 'button', 'keys'], array_column($screen->sections, 'type'));
        $this->assertSame(['program'], array_column($screen->sections[1]->items, 'key'));
        $this->assertSame('name', $screen->sections[2]->field->name);
        $this->assertSame('Work', $screen->sections[2]->field->value->get());
        $this->assertSame('start', $screen->sections[3]->key);
        $this->assertSame([new GoBack()->label()], array_column($screen->sections[4]->keys, 'label'));
    }

    public function test_the_screen_is_read_again_with_its_refresh_values(): void
    {
        $screen = new StartMenu($this->settings())->toMenuResponse();

        $this->assertSame('/terminal/menus/v1/start?program=claude', $screen->refreshAddress->get());
    }

    public function test_a_notice_stands_under_the_header_in_its_role(): void
    {
        $notice = StartNotice::NotRegistered->notice();
        $settings = $this->settings()->withNotice('not-registered', $notice);

        $screen = new StartMenu($settings)->toMenuResponse();

        $this->assertSame([
            'header',
            'notice',
            'list',
            'field',
            'button',
            'keys',
        ], array_column($screen->sections, 'type'));

        $this->assertSame(MenuRole::Danger, $screen->sections[1]->role);

        $this->assertSame(
            '/terminal/menus/v1/start?program=claude&notice=not-registered',
            $screen->refreshAddress->get(),
        );
    }

    /**
     * Settings with one choice, a name and a back key.
     */
    private function settings(): StartSettings
    {
        return new StartSettings(
            journalName: 'Journal',
            projectName: 'Project',
            choiceItems: [
                TerminalMenuItemData::withoutAddress('program', 'Program', Icon::Terminal),
            ],
            keys: [
                new GoBack(),
            ],
            notices: [],
            values: [
                'program' => 'claude',
                'name' => 'Work',
            ],
            refreshValues: [
                'program' => 'claude',
            ],
        );
    }
}
