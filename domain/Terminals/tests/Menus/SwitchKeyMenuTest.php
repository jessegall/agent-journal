<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\MenuAction;
use Domain\Terminals\Menus\SwitchKeyMenu;

#[TerminalMenuTest(SwitchKeyMenu::class)]
final class SwitchKeyMenuTest extends EngineTestCase
{
    public function test_it_offers_each_function_key_and_off_each_setting_itself(): void
    {
        $response = app(SwitchKeyMenu::class)->toMenuResponse();
        $items = $response->sections[2]->items;

        $this->assertSame('switch-key', $response->key);
        $this->assertCount(13, $items);
        $this->assertSame('{state.mark_F1}', $items[0]->mark->get());
        $this->assertSame(MenuAction::item('set_switch_key', ['key' => 'off'])->selection(), $items[12]->onSelect);
    }
}
