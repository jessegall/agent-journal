<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ConfirmAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;

#[Handles(ConfirmAccountCommand::class)]
final readonly class ConfirmAccountHandler extends CommandHandler
{
    /**
     * Forgets the account the agent had before.
     */
    public function handle(Agent $agent): Agent
    {
        $agent->confirmAccount();

        return $agent;
    }
}
