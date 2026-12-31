<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuSelectionData;
use App\Http\TerminalMenus\Offline\StartOverMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartOverMenu::class)]
final class StartOverMenuTest extends EngineTestCase
{
    public function test_the_screen_is_known_by_its_key(): void
    {
        $response = $this->app->make(StartOverMenu::class)->toMenuResponse();

        $this->assertSame('install-start-over', $response->key);
    }

    public function test_the_question_keeps_everything_first_and_deletes_second(): void
    {
        $confirm = $this->app->make(StartOverMenu::class)->toMenuResponse()->sections[1];

        $this->assertSame('confirm', $confirm->type);

        $expected = [['keep', MenuAction::cancel()->selection()], ['delete', MenuAction::goOn()->selection()]];
        $actual = array_map(static fn ($item): array => [$item->key, $item->onSelect], $confirm->items);

        $this->assertEquals(
            $expected,
            $actual,
        );
    }

    public function test_the_keys_choose_move_on_and_cancel(): void
    {
        $keys = $this->app->make(StartOverMenu::class)->toMenuResponse()->sections[2];

        $expected = [
            MenuAction::choose()->selection(),
            MenuAction::next()->selection(),
            MenuAction::cancel()->selection(),
        ];

        $actual = array_map(static fn ($key): MenuSelectionData => $key->onSelect, $keys->keys);

        $this->assertEquals(
            $expected,
            $actual,
        );
    }
}
