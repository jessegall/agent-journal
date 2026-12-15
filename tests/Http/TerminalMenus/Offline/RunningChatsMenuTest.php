<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Offline\RunningChatsMenu;

#[TerminalMenuTest(RunningChatsMenu::class)]
final class RunningChatsMenuTest extends EngineTestCase
{
    public function test_the_screen_holds_an_empty_list_the_launcher_fills_with_the_running_conversations(): void
    {
        $response = $this->app->make(RunningChatsMenu::class)->toMenuResponse();

        $this->assertSame('running-chats', $response->key);
        $this->assertSame(['header', 'list', 'text', 'keys'], array_column($response->sections, 'type'));
        $this->assertSame(['running', []], [$response->sections[1]->key, $response->sections[1]->items]);
        $this->assertEquals([new Choose()->hint(), new GoBack()->hint()], $response->sections[3]->keys);
    }
}
