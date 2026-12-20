<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use Domain\Terminals\Menus\DriverSessionsMenu;
use Tests\Support\Attributes\TerminalMenuTest;
use Tests\Support\EngineTestCase;

#[TerminalMenuTest(DriverSessionsMenu::class)]
final class DriverSessionsMenuTest extends EngineTestCase
{
    public function test_the_screen_repeats_one_item_for_each_resumable_session_the_launcher_names(): void
    {
        $response = $this->app->make(DriverSessionsMenu::class)->toMenuResponse();

        $this->assertSame('driver-sessions', $response->key);
        $this->assertSame(['header', 'list', 'text', 'keys'], array_column($response->sections, 'type'));

        $list = $response->sections[1];
        $item = $list->items[0];

        $this->assertSame(['sessions', 'sessions'], [$list->key, $list->repeatFor->get()]);
        $this->assertSame(['{row.key}', '{row.title}', '{row.prompt}'], [$item->key, $item->label, $item->line->get()]);
        $this->assertStringContainsString('{row.changed}', $item->detail->get());

        $this->assertEquals([
            MenuAction::move()->hint(),
            MenuAction::choose()->hint(),
            MenuAction::goBack()->hint(),
        ], $response->sections[3]->keys);
    }
}
