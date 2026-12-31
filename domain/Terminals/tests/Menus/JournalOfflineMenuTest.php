<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuSelectionData;
use Domain\Terminals\Menus\JournalOfflineMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalOfflineMenu::class)]
final class JournalOfflineMenuTest extends EngineTestCase
{
    public function test_the_screen_is_known_by_its_key(): void
    {
        $response = $this->app->make(JournalOfflineMenu::class)->toMenuResponse();

        $this->assertSame('journal-offline', $response->key);
    }

    public function test_retry_tries_again_and_quit_quits(): void
    {
        $list = $this->app->make(JournalOfflineMenu::class)->toMenuResponse()->sections[2];

        $this->assertSame(['retry', 'quit'], array_map(static fn ($item): string => $item->key, $list->items));
        $this->assertEquals(MenuAction::tryAgain()->selection(), $list->items[0]->onSelect);
        $this->assertEquals(MenuAction::quit()->selection(), $list->items[1]->onSelect);
    }

    public function test_the_keys_try_again_and_quit(): void
    {
        $keys = $this->app->make(JournalOfflineMenu::class)->toMenuResponse()->sections[3];
        $expected = [MenuAction::tryAgain()->selection(), MenuAction::quit()->selection()];
        $actual = array_map(static fn ($key): MenuSelectionData => $key->onSelect, $keys->keys);

        $this->assertEquals(
            $expected,
            $actual,
        );
    }
}
