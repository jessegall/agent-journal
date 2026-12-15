<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StartTerminalSession;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Projects\Models\Project;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use PhpOption\Option;

/**
 * Creates the chat of a terminal on the user's machine: its agent on the account chosen for its program, or else on the
 * user's local account, working in a project, the inbox of the user and the agent, and the driver run it reports to. The
 * local account is made with the given id when the user has none yet; the same start code gives back the chat made before.
 */
#[Atomic]
final readonly class StartTerminalSessionCommand extends TerminalCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $projectId
     * @param  CreateAgentData  $data
     * @param  string  $tokenHash
     * @param  AccountProvider  $provider
     * @param  string  $localAccountId
     * @param  CreateTerminalChatData  $chat
     * @param  Option<string>  $accountId
     */
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public CreateAgentData $data,
        public string $tokenHash,
        public AccountProvider $provider,
        public string $localAccountId,
        public CreateTerminalChatData $chat,
        public Option $accountId,
    ) {}
}
