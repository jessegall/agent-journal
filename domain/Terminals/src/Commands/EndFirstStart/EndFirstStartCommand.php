<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\EndFirstStart;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Ends the wait for the first run of an agent in a linked folder and shows in its chat that it did not start.
 *
 * @extends TerminalCommand<TerminalChatResource>
 */
#[Atomic]
final readonly class EndFirstStartCommand extends TerminalCommand
{
    /**
     * @param  string  $terminalChatId
     * @param  Option<string>  $reason  why it did not start; none when its user stopped it, so a message starts it again
     */
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        public Option $reason = new None(),
    ) {}
}
