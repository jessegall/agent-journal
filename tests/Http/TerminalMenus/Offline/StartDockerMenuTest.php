<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuSelectionData;
use App\Http\TerminalMenus\Offline\StartDockerMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartDockerMenu::class)]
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
        $expected = [['start', MenuAction::start()->selection()], ['close', MenuAction::close()->selection()]];
        $actual = array_map(static fn ($item): array => [$item->key, $item->onSelect], $list->items);

        $this->assertEquals(
            $expected,
            $actual,
        );
    }

    public function test_the_keys_move_choose_and_quit(): void
    {
        $keys = $this->app->make(StartDockerMenu::class)->toMenuResponse()->sections[3];

        $expected = [
            MenuAction::move()->selection(),
            MenuAction::choose()->selection(),
            MenuAction::quit()->selection(),
        ];

        $actual = array_map(static fn ($key): MenuSelectionData => $key->onSelect, $keys->keys);

        $this->assertEquals(
            $expected,
            $actual,
        );
    }
}
