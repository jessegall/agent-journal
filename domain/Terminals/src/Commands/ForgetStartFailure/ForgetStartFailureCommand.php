<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ForgetStartFailure;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Forgets why the agent of a chat could not go on, as the journal starts it again.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
#[InternalCommand]
final readonly class ForgetStartFailureCommand extends TerminalCommand
{
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
    ) {}
}
