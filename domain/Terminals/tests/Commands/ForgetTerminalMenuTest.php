<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\ForgetTerminalMenu\ForgetTerminalMenuCommand;
use Domain\Terminals\Models\TerminalMenu;
use Domain\Terminals\Tests\Concerns\ShowsMenus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ForgetTerminalMenuCommand::class)]
final class ForgetTerminalMenuTest extends EngineTestCase
{
    use ShowsMenus;

    public function test_a_forgotten_menu_can_be_asked_about_again(): void
    {
        $screen = self::screenOf(self::THEMES);

        $this->assertTrue(TerminalMenu::startAsking('claude', $screen));
        $this->assertFalse(TerminalMenu::startAsking('claude', $screen));

        $this->dispatch(new ForgetTerminalMenuCommand(TerminalMenu::query()->sole()->id));

        $this->assertTrue(TerminalMenu::startAsking('claude', $screen));
    }
}
