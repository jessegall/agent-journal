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
    public function test_the_screen_repeats_one_item_for_each_running_conversation_the_launcher_names(): void
    {
        $response = $this->app->make(RunningChatsMenu::class)->toMenuResponse();

        $this->assertSame('running-chats', $response->key);
        $this->assertSame(['header', 'list', 'text', 'keys'], array_column($response->sections, 'type'));

        $list = $response->sections[1];

        $this->assertSame(['running', 'running'], [$list->key, $list->repeatFor->get()]);
        $this->assertSame(['{row.key}', '{row.program}'], [$list->items[0]->key, $list->items[0]->label]);
        $this->assertEquals([new Choose()->hint(), new GoBack()->hint()], $response->sections[3]->keys);
    }
}
