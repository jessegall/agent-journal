<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Offline\InstallReviewMenu;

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

        $this->assertSame(
            [
                [
                    'keep',
                    new GoBack()->selection(),
                ],
                [
                    'delete',
                    new GoOn()->selection(),
                ],
            ],
            array_map(static fn ($item): array => [
                $item->key,
                $item->onSelect,
            ], $list->items),
        );
    }

    public function test_the_keys_move_choose_and_go_back(): void
    {
        $keys = $this->app->make(InstallReviewMenu::class)->toMenuResponse()->sections[3];

        $this->assertSame(
            [
                new Move()->selection(),
                new Choose()->selection(),
                new GoBack()->selection(),
            ],
            array_map(static fn ($key): array => $key->onSelect, $keys->keys),
        );
    }
}
