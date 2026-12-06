<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChooseNextStart;

use App\Agents\Models\AgentStartChoice;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentStartChoiceResolver;

/**
 * Keeps the choice for the agent's next start, in place of the one it kept before.
 */
final readonly class ChooseNextStartHandler implements CommandHandler
{
    public function handle(ChooseNextStartCommand $command): void
    {
        $choice = AgentStartChoiceResolver::for($command->agentId)->optional()->resolve()->getOrElse(null);

        if ($choice === null) {
            AgentStartChoice::create($command->agentId, $command->driver, $command->model, $command->account, null);

            return;
        }

        $choice->choose($command->driver, $command->model, $command->account);
    }
}
