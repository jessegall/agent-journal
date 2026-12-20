<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Offline\InstallReviewMenu;
use Tests\Support\Attributes\TerminalMenuTest;
use Tests\Support\EngineTestCase;

#[TerminalMenuTest(InstallReviewMenu::class)]
final class InstallReviewMenuTest extends EngineTestCase
{
    public function test_the_screen_is_known_by_its_key(): void
    {
        $response = $this->app->make(InstallReviewMenu::class)->toMenuResponse();

        $this->assertSame('install-review', $response->key);
    }

    public function test_the_choices_run_their_actions_with_the_safe_one_first(): void
    {
        $list = $this->app->make(InstallReviewMenu::class)->toMenuResponse()->sections[2];
        $expected = [['keep', MenuAction::goBack()->selection()], ['delete', MenuAction::goOn()->selection()]];
        $actual = array_map(static fn ($item): array => [$item->key, $item->onSelect], $list->items);

        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_the_keys_move_choose_and_go_back(): void
    {
        $keys = $this->app->make(InstallReviewMenu::class)->toMenuResponse()->sections[3];

        $expected = [
            MenuAction::move()->selection(),
            MenuAction::choose()->selection(),
            MenuAction::goBack()->selection(),
        ];

        $actual = array_map(static fn ($key): array => $key->onSelect, $keys->keys);

        $this->assertSame(
            $expected,
            $actual,
        );
    }
}
