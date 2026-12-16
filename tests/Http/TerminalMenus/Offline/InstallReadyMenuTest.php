<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Close;
use App\Http\TerminalMenus\Actions\OpenInBrowser;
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

    public function test_the_keys_open_the_address_and_enter_and_esc_close_the_finished_install(): void
    {
        $keys = $this->app->make(InstallReadyMenu::class)->toMenuResponse()->sections[4];

        $this->assertSame(
            [
                new OpenInBrowser('setup_address')->selection(),
                new Close()->selection(),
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
