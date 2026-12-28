<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use Domain\Terminals\Menus\DisconnectedMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DisconnectedMenu::class)]
final class DisconnectedMenuTest extends EngineTestCase
{
    public function test_the_screen_is_known_by_its_key(): void
    {
        $response = $this->app->make(DisconnectedMenu::class)->toMenuResponse();

        $this->assertSame('disconnected', $response->key);
    }

    public function test_it_offers_to_reconnect_or_to_go_on_without_the_journal(): void
    {
        $list = $this->app->make(DisconnectedMenu::class)->toMenuResponse()->sections[2];
        $actual = array_map(static fn ($item): string => $item->key, $list->items);

        $this->assertSame(['reconnect', 'without_journal'], $actual);

        $this->assertSame(MenuAction::tryAgain()->selection(), $list->items[0]->onSelect);
        $this->assertSame('work_without_journal', $list->items[1]->onSelect['type']);
    }

    public function test_the_notice_describes_the_disconnection(): void
    {
        $screen = $this->app->make(DisconnectedMenu::class)->toMenuResponse();

        $this->assertStringStartsWith('Chat disconnected', $screen->sections[1]->notice->title);
    }

    public function test_the_keys_go_on_without_the_journal_and_quit(): void
    {
        $keys = $this->app->make(DisconnectedMenu::class)->toMenuResponse()->sections[3];
        $actual = array_map(static fn ($key): string => $key->onSelect['type'], $keys->keys);

        $this->assertSame(
            ['work_without_journal', 'quit'],
            $actual,
        );
    }
}
