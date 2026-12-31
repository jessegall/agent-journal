<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ForgetTerminalMenu;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalMenu;

#[Handles(ForgetTerminalMenuCommand::class)]
final readonly class ForgetTerminalMenuHandler extends CommandHandler
{
    /**
     * Deletes the menu.
     */
    public function handle(TerminalMenu $terminalMenu): void
    {
        $terminalMenu->delete();
    }
}
