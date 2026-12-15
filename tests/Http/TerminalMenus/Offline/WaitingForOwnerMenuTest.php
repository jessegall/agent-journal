<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Offline\WaitingForOwnerMenu;

#[TerminalMenuTest(WaitingForOwnerMenu::class)]
final class WaitingForOwnerMenuTest extends EngineTestCase
{
    public function test_the_screen_waits_for_the_owner_with_the_code_and_the_address(): void
    {
        $response = $this->app->make(WaitingForOwnerMenu::class)->toMenuResponse();

        $allow = __('core.terminal_menus.offline.waiting_for_owner_menu.allow', ['code' => '{state.code}']);

        $this->assertSame('waiting-for-owner', $response->key);
        $this->assertSame(['header', 'text', 'progress', 'keys'], array_column($response->sections, 'type'));
        $this->assertSame([$allow, '{state.address}'], array_slice($response->sections[1]->lines, 0, 2));
        $this->assertSame('waiting', $response->sections[2]->key);
        $this->assertEquals([new GoBack()->hint()], $response->sections[3]->keys);
    }
}
