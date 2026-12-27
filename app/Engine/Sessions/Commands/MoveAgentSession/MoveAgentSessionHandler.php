<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\MoveAgentSession;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Sessions\Models\AgentSession;

#[Handles(MoveAgentSessionCommand::class)]
final readonly class MoveAgentSessionHandler extends CommandHandler
{
    public function handle(MoveAgentSessionCommand $command, AgentSession $session, Account $account): AgentSession
    {
        $session->moveTo($account);

        return $session;
    }
}
