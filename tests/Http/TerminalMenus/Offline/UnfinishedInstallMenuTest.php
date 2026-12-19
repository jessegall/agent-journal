<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Offline\UnfinishedInstallMenu;

#[TerminalMenuTest(UnfinishedInstallMenu::class)]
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

        $this->assertSame(
            [
                ['resume', MenuAction::goOn()->selection()],
                ['start_over', MenuAction::startOver()->selection()],
                ['another', MenuAction::goBack()->selection()],
            ],
            array_map(static fn ($item): array => [$item->key, $item->onSelect], $list->items),
        );
    }

    public function test_the_keys_move_choose_and_go_back(): void
    {
        $keys = $this->app->make(UnfinishedInstallMenu::class)->toMenuResponse()->sections[3];

        $this->assertSame(
            [MenuAction::move()->selection(), MenuAction::choose()->selection(), MenuAction::goBack()->selection()],
            array_map(static fn ($key): array => $key->onSelect, $keys->keys),
        );
    }
}
