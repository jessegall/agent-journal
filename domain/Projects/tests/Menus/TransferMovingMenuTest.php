<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Menus;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\MenuAction;
use Domain\Projects\Menus\TransferMovingMenu;

#[TerminalMenuTest(TransferMovingMenu::class)]
final class TransferMovingMenuTest extends EngineTestCase
{
    public function test_the_screen_turns_a_spinner_while_the_files_move(): void
    {
        $response = $this->app->make(TransferMovingMenu::class)->toMenuResponse();

        $this->assertSame('moving', $response->key);
        $this->assertSame(['header', 'progress', 'keys'], array_column($response->sections, 'type'));
        $this->assertSame('moving', $response->sections[1]->key);
        $this->assertEquals([MenuAction::goBack()->hint()], $response->sections[2]->keys);
    }
}
