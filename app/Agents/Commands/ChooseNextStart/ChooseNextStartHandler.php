<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChooseNextStart;

use PhpOption\Option;
use App\Resolvers\Agents\AgentResolver;
use App\Agents\Models\AgentStartChoice;
use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Keeps the choice for the agent's next start, in place of the one it kept before.
 */
final readonly class ChooseNextStartHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------


    ) {}

    public function handle(ChooseNextStartCommand $command): void
    {
        $found = Option::fromValue(AgentResolver::one($command->agentId)->resolve()->startChoice);

        if ($found->isEmpty()) {
            AgentStartChoice::create($command->agentId, $command->driver, $command->model, $command->account, null);

            return;
        }

        $choice = $found->get();

        $choice->choose($command->driver, $command->model, $command->account);
    }
}
