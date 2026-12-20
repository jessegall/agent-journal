<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Offline\InstallSharingMenu;

#[TerminalMenuTest(InstallSharingMenu::class)]
final class InstallSharingMenuTest extends EngineTestCase
{
    public function test_keeping_the_folders_private_comes_first_and_sharing_is_the_second_choice(): void
    {
        $response = $this->app->make(InstallSharingMenu::class)->toMenuResponse();
        $list = $response->sections[1];

        $this->assertSame('install-sharing', $response->key);

        $expected = [
            ['private', MenuAction::setValue('bridge', 'off')->selection()],
            ['shared', MenuAction::setValue('bridge', 'on')->selection()],
        ];

        $actual = array_map(static fn ($item): array => [$item->key, $item->onSelect], $list->items);

        $this->assertSame(
            $expected,
            $actual,
        );
    }
}
