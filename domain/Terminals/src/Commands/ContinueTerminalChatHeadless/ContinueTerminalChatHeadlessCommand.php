<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ContinueTerminalChatHeadless;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Lets the agent of a closed terminal go on without one at once, as its owner asked.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
#[PageCommand]
#[Policy(TerminalChat::class, Authorize::Update)]
final readonly class ContinueTerminalChatHeadlessCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
