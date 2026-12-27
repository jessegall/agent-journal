<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\MoveAgentSession;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Resources\AgentSessionResource;

/**
 * Stores that an account has the conversation of a session.
 *
 * @extends Command<AgentSessionResource>
 */
#[InternalCommand]
final readonly class MoveAgentSessionCommand extends Command
{
    public function __construct(
        #[Target(AgentSession::class)]
        public string $sessionId,
        #[Target(Account::class)]
        public string $accountId,
    ) {}
}
