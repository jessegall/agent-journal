<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\SetSwitchKey;
use App\Http\TerminalMenus\Offline\SwitchKeyMenu;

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
        $this->assertSame(new SetSwitchKey('off')->selection(), $items[12]->onSelect);
    }
}
