<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\Close;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\Start;
use App\Http\TerminalMenus\Offline\StartDockerMenu;

#[TerminalMenuTest(StartDockerMenu::class)]
final class StartDockerMenuTest extends EngineTestCase
{
    public function test_the_screen_is_known_by_its_key(): void
    {
        $response = $this->app->make(StartDockerMenu::class)->toMenuResponse();

        $this->assertSame('start-docker', $response->key);
    }

    public function test_the_choices_start_docker_or_close(): void
    {
        $list = $this->app->make(StartDockerMenu::class)->toMenuResponse()->sections[2];

        $this->assertSame(
            [
                [
                    'start',
                    new Start()->selection(),
                ],
                [
                    'close',
                    new Close()->selection(),
                ],
            ],
            array_map(static fn ($item): array => [
                $item->key,
                $item->onSelect,
            ], $list->items),
        );
    }

    public function test_the_keys_move_choose_and_quit(): void
    {
        $keys = $this->app->make(StartDockerMenu::class)->toMenuResponse()->sections[3];

        $this->assertSame(
            [
                new Move()->selection(),
                new Choose()->selection(),
                new Quit()->selection(),
            ],
            array_map(static fn ($key): array => $key->onSelect, $keys->keys),
        );
    }
}
