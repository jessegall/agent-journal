<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AskAboutTerminalMenu;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Dto\TerminalScreen;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalMenuResource;

/**
 * Has a disposable agent choose a line of the menu on the screen of a terminal, once for the whole journal.
 *
 * @extends TerminalCommand<TerminalMenuResource>
 */
#[InternalCommand]
final readonly class AskAboutTerminalMenuCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public string $program,
        public TerminalScreen $screen,
    ) {}
}
