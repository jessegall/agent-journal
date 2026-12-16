<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Offline\LinkWaitingMenu;

#[TerminalMenuTest(LinkWaitingMenu::class)]
final class LinkWaitingMenuTest extends EngineTestCase
{
    public function test_the_screen_is_known_by_its_key(): void
    {
        $response = $this->app->make(LinkWaitingMenu::class)->toMenuResponse();

        $this->assertSame('link-waiting', $response->key);
    }

    public function test_the_screen_waits_with_a_spinner(): void
    {
        $spinner = $this->app->make(LinkWaitingMenu::class)->toMenuResponse()->sections[2];

        $this->assertSame([
            'waiting',
            __('core.terminal_menus.offline.link_waiting_menu.waiting'),
        ], [
            $spinner->key,
            $spinner->label,
        ]);
    }

    public function test_the_only_key_quits(): void
    {
        $keys = $this->app->make(LinkWaitingMenu::class)->toMenuResponse()->sections[3];

        $this->assertSame(
            [
                new Quit()->selection(),
            ],
            array_map(static fn ($key): array => $key->onSelect, $keys->keys),
        );
    }
}
