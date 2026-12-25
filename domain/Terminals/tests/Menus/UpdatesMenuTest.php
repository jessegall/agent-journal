<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use Domain\Terminals\Menus\UpdatesMenu;
use Tests\Support\Attributes\TerminalMenuTest;
use Tests\Support\EngineTestCase;

#[TerminalMenuTest(UpdatesMenu::class)]
final class UpdatesMenuTest extends EngineTestCase
{
    public function test_an_enter_meant_for_the_driver_never_gives_the_yes(): void
    {
        $items = $this->app->make(UpdatesMenu::class)->toMenuResponse()->sections[2]->items;

        $this->assertSame(['ask', 'always'], array_map(static fn ($item): string => $item->key, $items));
    }
}
