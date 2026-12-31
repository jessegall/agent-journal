<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ChooseTerminalMenuLine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalMenu;
use Domain\Terminals\Support\MenuGuard;

#[Handles(ChooseTerminalMenuLineCommand::class)]
final readonly class ChooseTerminalMenuLineHandler extends CommandHandler
{
    public function __construct(private MenuGuard $guard) {}

    /**
     * Keeps the line when it may be taken; any other choice leaves the menu to a person.
     */
    public function handle(ChooseTerminalMenuLineCommand $command, TerminalMenu $terminalMenu): TerminalMenu
    {
        $permitted = $command->line->filter(fn (int $line): bool => $this->guard->permits(
            $terminalMenu->lines,
            $line,
            $terminalMenu->has_whole_question,
        ));

        if ($permitted->isEmpty()) {
            $terminalMenu->leaveToPerson();
        }

        $permitted->forAll($terminalMenu->chooseLine(...));

        return $terminalMenu;
    }
}
