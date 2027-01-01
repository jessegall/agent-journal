<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReconnectTerminalChat;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Projects\Models\Project;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\ContinuationProofData;
use Domain\Terminals\Models\TerminalChat;

/**
 * Takes up an offline terminal chat from the terminal its owner allowed: a new run of the same agent, working in the
 * project and called with the token, bound to the chat; of two terminals that try, one wins. The one that won gets the
 * same run when it sends the same again.
 *
 * @extends TerminalCommand<DriverRunContract>
 */
#[Atomic]
final readonly class ReconnectTerminalChatCommand extends TerminalCommand
{
    /**
     * @param  string  $terminalChatId
     * @param  string  $projectId
     * @param  string  $tokenHash
     * @param  ContinuationProofData  $proof
     * @param  Option<string>  $machineMark
     * @param  Option<string>  $linkedFolder  the folder of the link the terminal calls with
     */
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        #[Target(Project::class)]
        public string $projectId,
        public string $tokenHash,
        public ContinuationProofData $proof,
        public Option $machineMark = new None(),
        public Option $linkedFolder = new None(),
    ) {}
}
