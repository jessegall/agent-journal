<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RecordAccountChangeWait;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Enums\AccountChangeWait;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Records what a terminal waits for before it goes on with the account chosen for its agent.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
final readonly class RecordAccountChangeWaitCommand extends TerminalCommand
{
    /**
     * @param  string  $terminalChatId
     * @param  Option<AccountChangeWait>  $wait  none when no other account is chosen
     */
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public Option $wait = new None(),
    ) {}
}
