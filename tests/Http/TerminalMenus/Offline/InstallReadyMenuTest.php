<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\Close;
use App\Http\TerminalMenus\Actions\OpenInBrowser;
use App\Http\TerminalMenus\Actions\SetValue;
use App\Http\TerminalMenus\Offline\InstallReadyMenu;

#[TerminalMenuTest(InstallReadyMenu::class)]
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
        $list = $this->app->make(InstallReadyMenu::class)->toMenuResponse()->sections[4];

        $this->assertSame(
            [
                new SetValue('build_cache', 'keep')->selection(),
                new SetValue('build_cache', 'clear')->selection(),
            ],
            array_map(static fn ($item): array => $item->onSelect, $list->items),
        );
    }

    public function test_the_keys_choose_open_the_address_and_esc_closes_the_finished_install(): void
    {
        $keys = $this->app->make(InstallReadyMenu::class)->toMenuResponse()->sections[5];

        $this->assertSame(
            [
                new Choose()->selection(),
                new OpenInBrowser('setup_address')->selection(),
                new Close()->selection(),
            ],
            array_map(static fn ($key): array => $key->onSelect, $keys->keys),
        );
    }

    public function test_no_key_quits_the_finished_install(): void
    {
        $actionsByKey = [];

        foreach ($this->app->make(InstallReadyMenu::class)->toMenuResponse()->bindings as $binding) {
            foreach ($binding->input as $input) {
                $actionsByKey[$input] ??= $binding->onSelect['type'];
            }
        }

        $this->assertNotContains('quit', $actionsByKey);
    }
}
