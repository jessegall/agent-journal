<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuSelectionData;
use App\Http\TerminalMenus\Offline\InstallReadyMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstallReadyMenu::class)]
final class InstallReadyMenuTest extends EngineTestCase
{
    public function test_the_screen_is_known_by_its_key(): void
    {
        $response = $this->app->make(InstallReadyMenu::class)->toMenuResponse();

        $this->assertSame('install-ready', $response->key);
    }

    public function test_the_header_shows_the_finished_install(): void
    {
        $header = $this->app->make(InstallReadyMenu::class)->toMenuResponse()->sections[0];

        $this->assertTrue($header->isDone);
    }

    public function test_each_way_to_complete_the_install_sets_whether_the_build_cache_is_kept(): void
    {
        $list = $this->app->make(InstallReadyMenu::class)->toMenuResponse()->sections[5];

        $expected = [
            MenuAction::setValue('build_cache', 'keep')->selection(),
            MenuAction::setValue('build_cache', 'clear')->selection(),
        ];

        $actual = array_map(static fn ($item): MenuSelectionData => $item->onSelect, $list->items);

        $this->assertEquals(
            $expected,
            $actual,
        );
    }

    public function test_the_keys_choose_open_the_address_and_esc_closes_the_finished_install(): void
    {
        $keys = $this->app->make(InstallReadyMenu::class)->toMenuResponse()->sections[6];

        $expected = [
            MenuAction::choose()->selection(),
            MenuAction::openInBrowser('setup_address')->selection(),
            MenuAction::close()->selection(),
        ];

        $actual = array_map(static fn ($key): MenuSelectionData => $key->onSelect, $keys->keys);

        $this->assertEquals(
            $expected,
            $actual,
        );
    }

    public function test_no_key_quits_the_finished_install(): void
    {
        $actionsByKey = [];

        foreach ($this->app->make(InstallReadyMenu::class)->toMenuResponse()->bindings as $binding) {
            foreach ($binding->input as $input) {
                $actionsByKey[$input] ??= $binding->onSelect->type;
            }
        }

        $this->assertNotContains('quit', $actionsByKey);
    }
}
