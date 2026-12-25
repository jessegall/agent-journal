<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AskAboutTerminalUpdates;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Has a terminal show its user the question whether it takes the newer files of the journal by itself. Only a key press
 * there answers it.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
#[PageCommand]
#[Policy(TerminalChat::class, Authorize::Update)]
final readonly class AskAboutTerminalUpdatesCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
