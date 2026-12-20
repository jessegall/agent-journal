<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Offline\InstallReachMenu;

#[TerminalMenuTest(InstallReachMenu::class)]
final class InstallReachMenuTest extends EngineTestCase
{
    public function test_each_way_users_reach_the_journal_sets_the_reach(): void
    {
        $list = $this->app->make(InstallReachMenu::class)->toMenuResponse()->sections[1];

        $expected = [
            ['address', MenuAction::setValue('reach', 'address')->selection()],
            ['proxy', MenuAction::setValue('reach', 'proxy')->selection()],
            ['served', MenuAction::setValue('reach', 'served')->selection()],
        ];

        $actual = array_map(static fn ($item): array => [$item->key, $item->onSelect], $list->items);

        $this->assertSame(
            $expected,
            $actual,
        );
    }
}
