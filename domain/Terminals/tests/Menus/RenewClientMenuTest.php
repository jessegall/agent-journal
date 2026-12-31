<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use Domain\Terminals\Menus\RenewClientMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RenewClientMenu::class)]
final class RenewClientMenuTest extends EngineTestCase
{
    public function test_the_update_waits_for_a_yes(): void
    {
        $response = $this->app->make(RenewClientMenu::class)->toMenuResponse();
        $items = $response->sections[2]->items;

        $this->assertSame('renew-client', $response->key);
        $this->assertEquals(MenuAction::cancel()->selection(), $items[0]->onSelect);
        $this->assertEquals(MenuAction::goOn()->selection(), $items[1]->onSelect);
        $this->assertSame('always', $items[2]->key);
    }
}
