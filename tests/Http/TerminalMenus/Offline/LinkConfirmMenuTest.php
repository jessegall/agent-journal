<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Cancel;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Offline\LinkConfirmMenu;

#[TerminalMenuTest(LinkConfirmMenu::class)]
final class LinkConfirmMenuTest extends EngineTestCase
{
    public function test_the_screen_is_known_by_its_key(): void
    {
        $response = $this->app->make(LinkConfirmMenu::class)->toMenuResponse();

        $this->assertSame('link-confirm', $response->key);
    }

    public function test_enter_links_the_folder_and_esc_cancels(): void
    {
        $keys = $this->app->make(LinkConfirmMenu::class)->toMenuResponse()->sections[4];

        $this->assertSame(
            [
                new GoOn()->selection(),
                new Cancel()->selection(),
            ],
            array_map(static fn ($key): array => $key->onSelect, $keys->keys),
        );
    }
}
