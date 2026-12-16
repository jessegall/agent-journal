<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\SetValue;
use App\Http\TerminalMenus\Offline\InstallSharingMenu;

#[TerminalMenuTest(InstallSharingMenu::class)]
final class InstallSharingMenuTest extends EngineTestCase
{
    public function test_keeping_the_folders_private_comes_first_and_sharing_is_the_second_choice(): void
    {
        $response = $this->app->make(InstallSharingMenu::class)->toMenuResponse();
        $list = $response->sections[1];

        $this->assertSame('install-sharing', $response->key);

        $this->assertSame(
            [
                [
                    'private',
                    new SetValue('bridge', 'off')->selection(),
                ],
                [
                    'shared',
                    new SetValue('bridge', 'on')->selection(),
                ],
            ],
            array_map(static fn ($item): array => [
                $item->key,
                $item->onSelect,
            ], $list->items),
        );
    }
}
