<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChooseNextStart;

use App\Agents\Models\AgentStartChoice;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentStartChoiceResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Keeps the choice for the agent's next start, in place of the one it kept before.
 */
final readonly class ChooseNextStartHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentStartChoiceResolver $choice,

    ) {}

    public function handle(ChooseNextStartCommand $command): void
    {
        $found = $this->choice->for($command->agentId)->optional()->resolve();

        if ($found->isEmpty()) {
            AgentStartChoice::create($command->agentId, $command->driver, $command->model, $command->account, null);

            return;
        }

        $choice = $found->get();

        $choice->choose($command->driver, $command->model, $command->account);
    }
}
