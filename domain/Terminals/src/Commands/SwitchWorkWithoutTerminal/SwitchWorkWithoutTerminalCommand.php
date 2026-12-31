<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\SwitchWorkWithoutTerminal;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Authorization\Authorize;
use App\Authorization\Policy;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\SwitchWorkWithoutTerminalData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Lets the agent of a terminal chat work while its terminal is closed, or has its work wait until it opens.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
#[PageCommand]
#[Policy(TerminalChat::class, Authorize::Update)]
final readonly class SwitchWorkWithoutTerminalCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public SwitchWorkWithoutTerminalData $data,
    ) {}
}
