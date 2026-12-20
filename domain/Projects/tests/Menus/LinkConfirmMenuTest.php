<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Menus;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\MenuAction;
use Domain\Projects\Menus\LinkConfirmMenu;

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
        $expected = [MenuAction::goOn()->selection(), MenuAction::cancel()->selection()];
        $actual = array_map(static fn ($key): array => $key->onSelect, $keys->keys);

        $this->assertSame(
            $expected,
            $actual,
        );
    }
}
