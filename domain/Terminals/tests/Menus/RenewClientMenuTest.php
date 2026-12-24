<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use Domain\Terminals\Menus\RenewClientMenu;
use Tests\Support\Attributes\TerminalMenuTest;
use Tests\Support\EngineTestCase;

#[TerminalMenuTest(RenewClientMenu::class)]
final class RenewClientMenuTest extends EngineTestCase
{
    public function test_the_update_waits_for_a_yes(): void
    {
        $response = $this->app->make(RenewClientMenu::class)->toMenuResponse();
        $items = $response->sections[1]->items;

        $this->assertSame('renew-client', $response->key);
        $this->assertSame(MenuAction::cancel()->selection(), $items[0]->onSelect);
        $this->assertSame(MenuAction::goOn()->selection(), $items[1]->onSelect);
        $this->assertSame('always', $items[2]->key);
    }
}
