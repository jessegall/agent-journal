<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\TakeChosenAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;

#[Handles(TakeChosenAccountCommand::class)]
final readonly class TakeChosenAccountHandler extends CommandHandler
{
    /**
     * Puts the agent on the chosen account; nothing without one.
     */
    public function handle(Agent $agent): Agent
    {
        $agent->takeChosenAccount();

        return $agent;
    }
}
