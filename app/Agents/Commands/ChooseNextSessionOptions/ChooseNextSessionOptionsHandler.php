<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChooseNextSessionOptions;

use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use PhpOption\Option;

/**
 * Keeps the choice for the agent's next start, in place of the one it kept before.
 */
final readonly class ChooseNextSessionOptionsHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('startChoice')]
        private AgentResolver $agent,

    ) {}

    public function handle(ChooseNextSessionOptionsCommand $command): void
    {
        $agent = $this->agent->resolve();

        $this->chooseFor($agent, $command);
    }

    private function chooseFor(Agent $agent, ChooseNextSessionOptionsCommand $command): void
    {
        $found = Option::fromValue($agent->startChoice);

        $account = $command->account;
        $driver = $command->driver;
        $model = $command->model;

        if ($found->isEmpty()) {
            $agent->createAgentStartChoice($driver, $model, $account, null);

            return;
        }

        $choice = $found->get();

        $choice->choose($driver, $model, $account);
    }
}
