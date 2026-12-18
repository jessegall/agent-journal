<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use App\Http\TerminalMenus\Actions\Edit;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Terminals\Menus\Actions\ReturnToProgram;
use Domain\Terminals\Menus\SettingsMenu;

#[TerminalMenuTest(SettingsMenu::class)]
final class SettingsMenuTest extends EngineTestCase
{
    public function test_the_screen_lists_its_items_and_sends_the_chosen_values_back(): void
    {
        $item = TerminalMenuItemData::withoutAddress('model', 'Model', Icon::Terminal);
        $chosen = ['model' => 'opus'];

        $screen = new SettingsMenu('Ada', 'Claude', [$item], $chosen, 'off')->toMenuResponse();

        $this->assertSame('settings', $screen->key);
        $this->assertSame(__('terminals.menus.settings.title'), $screen->title);
        $this->assertSame($chosen, $screen->values);
        $this->assertSame(['header', 'list', 'text', 'keys'], array_column($screen->sections, 'type'));
        $this->assertSame(['model'], array_column($screen->sections[1]->items, 'key'));
    }

    public function test_a_terminal_without_a_switch_key_has_only_edit_and_back(): void
    {
        $screen = new SettingsMenu('Ada', 'Claude', [], [], 'off')->toMenuResponse();

        $this->assertSame([
            new Edit()->label(),
            new GoBack()->label(),
        ], array_column($screen->sections[3]->keys, 'label'));
    }

    public function test_a_terminal_with_a_switch_key_can_return_to_its_program(): void
    {
        $screen = new SettingsMenu('Ada', 'Claude', [], [], 'ctrl-b')->toMenuResponse();

        $switch = new ReturnToProgram('Claude', 'ctrl-b');
        $labels = array_column($screen->sections[3]->keys, 'label');

        $this->assertCount(3, $labels);
        $this->assertSame($switch->label(), $labels[1]);
        $this->assertSame(new GoBack()->label(), $labels[2]);
    }

    public function test_the_working_notice_shows_only_while_a_turn_runs(): void
    {
        $idle = new SettingsMenu('Ada', 'Claude', [], [], 'off', false)->toMenuResponse();
        $working = new SettingsMenu('Ada', 'Claude', [], [], 'off', true)->toMenuResponse();

        $this->assertNotContains('progress', array_column($idle->sections, 'type'));
        $this->assertSame(['header', 'progress', 'list', 'text', 'keys'], array_column($working->sections, 'type'));
    }
}
