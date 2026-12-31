<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ReturnToAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;

#[Handles(ReturnToAccountCommand::class)]
final readonly class ReturnToAccountHandler extends CommandHandler
{
    /**
     * Puts the agent back on the account it had; nothing for one that works on the chosen one already.
     */
    public function handle(Agent $agent): Agent
    {
        $agent->returnToAccount();

        return $agent;
    }
}
