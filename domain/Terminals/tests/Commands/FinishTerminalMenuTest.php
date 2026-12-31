<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\FinishTerminalMenu\FinishTerminalMenuCommand;
use Domain\Terminals\Enums\MenuResult;
use Domain\Terminals\Enums\TerminalMenuState;
use Domain\Terminals\Models\TerminalMenu;
use Domain\Terminals\Tests\Concerns\ShowsMenus;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishTerminalMenuCommand::class)]
final class FinishTerminalMenuTest extends EngineTestCase
{
    use ShowsMenus;
    use StartsTerminalChats;

    #[TestWith([MenuResult::Gone, TerminalMenuState::Solved])]
    #[TestWith([MenuResult::Stays, TerminalMenuState::Person])]
    public function test_a_chosen_line_is_kept_only_when_it_helped(MenuResult $result, TerminalMenuState $state): void
    {
        $menu = $this->askedMenu();

        $menu->chooseLine(3);

        $this->finish($menu, $result);

        $this->assertSame($state, $menu->fresh()->state);
    }

    public function test_a_menu_without_a_choice_stays_as_it_is(): void
    {
        $menu = $this->askedMenu();

        $this->finish($menu, MenuResult::Gone);

        $this->assertSame(TerminalMenuState::Asked, $menu->fresh()->state);
    }

    /**
     * Has the terminal of a new chat say what became of the menu.
     */
    private function finish(TerminalMenu $menu, MenuResult $result): void
    {
        $origin = $this->startedClaudeChat()->origin();

        $this->dispatch(new FinishTerminalMenuCommand($menu->id, $origin, $result));
    }

    /**
     * The menu of the themes, kept as one an agent is asked about.
     */
    private function askedMenu(): TerminalMenu
    {
        TerminalMenu::startAsking('claude', self::screenOf(self::THEMES));

        return TerminalMenu::query()->sole();
    }
}
