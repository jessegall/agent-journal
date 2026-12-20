<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Offline\WaitForDockerMenu;

#[TerminalMenuTest(WaitForDockerMenu::class)]
final class WaitForDockerMenuTest extends EngineTestCase
{
    public function test_the_screen_is_known_by_its_key(): void
    {
        $response = $this->app->make(WaitForDockerMenu::class)->toMenuResponse();

        $this->assertSame('wait-for-docker', $response->key);
    }

    public function test_the_screen_waits_with_a_spinner_filled_from_the_state(): void
    {
        $spinner = $this->app->make(WaitForDockerMenu::class)->toMenuResponse()->sections[2];

        $this->assertSame(['docker', '{state.wait_doing}'], [$spinner->key, $spinner->label]);
    }

    public function test_the_only_key_quits(): void
    {
        $keys = $this->app->make(WaitForDockerMenu::class)->toMenuResponse()->sections[3];
        $expected = [MenuAction::quit()->selection()];
        $actual = array_map(static fn ($key): array => $key->onSelect, $keys->keys);

        $this->assertSame(
            $expected,
            $actual,
        );
    }
}
