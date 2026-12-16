<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Offline\RunningConversationsMenu;

#[TerminalMenuTest(RunningConversationsMenu::class)]
final class RunningConversationsMenuTest extends EngineTestCase
{
    public function test_the_screen_repeats_one_item_for_each_running_conversation_the_launcher_names(): void
    {
        $response = $this->app->make(RunningConversationsMenu::class)->toMenuResponse();

        $this->assertSame('running-conversations', $response->key);
        $this->assertSame(['header', 'list', 'text', 'keys'], array_column($response->sections, 'type'));

        $list = $response->sections[1];

        $this->assertSame(['running', 'running'], [$list->key, $list->repeatFor->get()]);
        $this->assertSame(['{row.key}', '{row.program}'], [$list->items[0]->key, $list->items[0]->label]);
        $this->assertStringContainsString('{row.started}', (string) $list->items[0]->markLabel);

        $this->assertEquals([
            new Move()->hint(),
            new Choose()->hint(),
            new GoBack()->hint(),
        ], $response->sections[3]->keys);
    }
}
