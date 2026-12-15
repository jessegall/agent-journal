<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Offline\TransferMovingMenu;

#[TerminalMenuTest(TransferMovingMenu::class)]
final class TransferMovingMenuTest extends EngineTestCase
{
    public function test_the_screen_turns_a_spinner_while_the_files_move(): void
    {
        $response = $this->app->make(TransferMovingMenu::class)->toMenuResponse();

        $this->assertSame('moving', $response->key);
        $this->assertSame(['header', 'progress', 'keys'], array_column($response->sections, 'type'));
        $this->assertSame('moving', $response->sections[1]->key);
        $this->assertEquals([new GoBack()->hint()], $response->sections[2]->keys);
    }
}
