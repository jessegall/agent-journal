<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuSelectionData;
use App\Http\TerminalMenus\Offline\InstallWhereMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstallWhereMenu::class)]
final class InstallWhereMenuTest extends EngineTestCase
{
    public function test_the_screen_is_known_by_its_key(): void
    {
        $response = $this->app->make(InstallWhereMenu::class)->toMenuResponse();

        $this->assertSame('install-where', $response->key);
    }

    public function test_each_choice_sets_the_location(): void
    {
        $list = $this->app->make(InstallWhereMenu::class)->toMenuResponse()->sections[1];

        $expected = [
            ['machine', MenuAction::setValue('place', 'machine')->selection()],
            ['server', MenuAction::setValue('place', 'server')->selection()],
            ['cluster', MenuAction::setValue('place', 'cluster')->selection()],
        ];

        $actual = array_map(static fn ($item): array => [$item->key, $item->onSelect], $list->items);

        $this->assertEquals(
            $expected,
            $actual,
        );
    }

    public function test_only_the_cluster_waits_for_one_that_answers(): void
    {
        $list = $this->app->make(InstallWhereMenu::class)->toMenuResponse()->sections[1];
        $actual = array_map(static fn ($item): bool => $item->showsWith->isDefined(), $list->items);

        $this->assertSame(
            [false, false, true],
            $actual,
        );
    }

    public function test_the_keys_move_choose_and_go_back(): void
    {
        $keys = $this->app->make(InstallWhereMenu::class)->toMenuResponse()->sections[2];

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
