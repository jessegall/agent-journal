<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuSelectionData;
use App\Http\TerminalMenus\Offline\UnfinishedInstallMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UnfinishedInstallMenu::class)]
final class UnfinishedInstallMenuTest extends EngineTestCase
{
    public function test_the_screen_is_known_by_its_key(): void
    {
        $response = $this->app->make(UnfinishedInstallMenu::class)->toMenuResponse();

        $this->assertSame('install-unfinished', $response->key);
    }

    public function test_the_choices_run_their_actions_with_the_safe_one_first(): void
    {
        $list = $this->app->make(UnfinishedInstallMenu::class)->toMenuResponse()->sections[2];

        $expected = [
            ['resume', MenuAction::goOn()->selection()],
            ['start_over', MenuAction::startOver()->selection()],
            ['another', MenuAction::goBack()->selection()],
        ];

        $actual = array_map(static fn ($item): array => [$item->key, $item->onSelect], $list->items);

        $this->assertEquals(
            $expected,
            $actual,
        );
    }

    public function test_the_keys_move_choose_and_go_back(): void
    {
        $keys = $this->app->make(UnfinishedInstallMenu::class)->toMenuResponse()->sections[3];

        $expected = [
            MenuAction::move()->selection(),
            MenuAction::choose()->selection(),
            MenuAction::goBack()->selection(),
        ];

        $actual = array_map(static fn ($key): MenuSelectionData => $key->onSelect, $keys->keys);

        $this->assertEquals(
            $expected,
            $actual,
        );
    }
}
