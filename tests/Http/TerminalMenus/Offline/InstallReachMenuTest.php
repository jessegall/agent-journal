<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\SetValue;
use App\Http\TerminalMenus\Offline\InstallReachMenu;

#[TerminalMenuTest(InstallReachMenu::class)]
final class InstallReachMenuTest extends EngineTestCase
{
    public function test_each_way_people_reach_the_journal_sets_the_reach(): void
    {
        $list = $this->app->make(InstallReachMenu::class)->toMenuResponse()->sections[1];

        $this->assertSame(
            [
                [
                    'address',
                    new SetValue('reach', 'address')->selection(),
                ],
                [
                    'proxy',
                    new SetValue('reach', 'proxy')->selection(),
                ],
                [
                    'served',
                    new SetValue('reach', 'served')->selection(),
                ],
            ],
            array_map(static fn ($item): array => [
                $item->key,
                $item->onSelect,
            ], $list->items),
        );
    }
}
