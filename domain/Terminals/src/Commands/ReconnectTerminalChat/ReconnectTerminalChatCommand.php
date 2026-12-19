<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReconnectTerminalChat;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Projects\Models\Project;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\ContinuationProofData;
use Domain\Terminals\Models\TerminalChat;

/**
 * Takes up an offline terminal chat from the terminal its owner allowed: a new run of the same agent, working in the
 * project and called with the token, bound to the chat; of two terminals that try, one wins.
 *
 * @extends TerminalCommand<DriverRunResource>
 */
#[Atomic]
final readonly class ReconnectTerminalChatCommand extends TerminalCommand
{
    /**
     * @param  string  $terminalChatId
     * @param  string  $projectId
     * @param  string  $tokenHash
     * @param  class-string<Driver>  $driver
     * @param  ContinuationProofData  $proof
     */
    public function __construct(
        #[Target(TerminalChat::class)]
        public string $terminalChatId,
        #[Target(Project::class)]
        public string $projectId,
        public string $tokenHash,
        public string $driver,
        public ContinuationProofData $proof,
    ) {}
}
