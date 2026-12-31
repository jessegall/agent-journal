<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\FinishTerminalMenu;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Enums\MenuResult;
use Domain\Terminals\Jobs\MarkPressedMenu;
use Domain\Terminals\Models\TerminalMenu;
use Generator;

#[Handles(FinishTerminalMenuCommand::class)]
final readonly class FinishTerminalMenuHandler extends CommandHandler
{
    /**
     * Takes the line again for the same menu once it helped, with a line in the chat; a menu that stayed is left to a
     * person. Nothing changes for a menu without a choice.
     *
     * @param  FinishTerminalMenuCommand  $command
     * @param  TerminalMenu  $terminalMenu
     * @return Generator<int, MarkPressedMenu, mixed, TerminalMenu>
     */
    public function handle(FinishTerminalMenuCommand $command, TerminalMenu $terminalMenu): Generator
    {
        foreach ($terminalMenu->lineToTake() as $line) {
            if ($command->result->is(MenuResult::Stays)) {
                $terminalMenu->leaveToPerson();

                continue;
            }

            $terminalMenu->markSolved();

            yield new MarkPressedMenu($command->origin, $terminalMenu->lines, $line);
        }

        return $terminalMenu;
    }
}
