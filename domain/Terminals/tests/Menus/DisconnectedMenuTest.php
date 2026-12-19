<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\TryAgain;
use Domain\Terminals\Menus\Actions\WorkWithoutJournal;
use Domain\Terminals\Menus\DisconnectedMenu;

#[TerminalMenuTest(DisconnectedMenu::class)]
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

        $this->assertSame([
            'reconnect',
            'without_journal',
        ], array_map(static fn ($item): string => $item->key, $list->items));

        $this->assertSame(new TryAgain()->selection(), $list->items[0]->onSelect);
        $this->assertSame(new WorkWithoutJournal()->selection(), $list->items[1]->onSelect);
    }

    public function test_the_keys_go_on_without_the_journal_and_quit(): void
    {
        $keys = $this->app->make(DisconnectedMenu::class)->toMenuResponse()->sections[3];

        $this->assertSame(
            [new WorkWithoutJournal()->selection(), new Quit()->selection()],
            array_map(static fn ($key): array => $key->onSelect, $keys->keys),
        );
    }
}
