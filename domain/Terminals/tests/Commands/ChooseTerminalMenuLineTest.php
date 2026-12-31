<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Terminals\Commands\ChooseTerminalMenuLine\ChooseTerminalMenuLineCommand;
use Domain\Terminals\Enums\TerminalMenuState;
use Domain\Terminals\Models\TerminalMenu;
use Domain\Terminals\Tests\Concerns\ShowsMenus;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChooseTerminalMenuLineCommand::class)]
final class ChooseTerminalMenuLineTest extends EngineTestCase
{
    use ShowsMenus;

    /**
     * @param  Option<int>  $line
     * @param  TerminalMenuState  $state
     */
    #[DataProvider('choices')]
    public function test_only_a_line_that_may_be_taken_is_kept(Option $line, TerminalMenuState $state): void
    {
        $menu = $this->askedMenu();

        $this->dispatch(new ChooseTerminalMenuLineCommand($menu->id, $line));

        $this->assertSame($state, $menu->fresh()->state);
        $this->assertSame($state === TerminalMenuState::Chosen, $menu->fresh()->lineToTake()->isDefined());
    }

    /**
     * @return iterable<string, array{Option<int>, TerminalMenuState}>
     */
    public static function choices(): iterable
    {
        yield 'an option' => [new Some(3), TerminalMenuState::Chosen];
        yield 'no line' => [new None(), TerminalMenuState::Person];
        yield 'a line that is not there' => [new Some(9), TerminalMenuState::Person];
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
