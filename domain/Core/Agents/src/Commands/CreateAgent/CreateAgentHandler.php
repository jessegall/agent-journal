<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CreateAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Models\Agent;
use Generator;

#[Handles(CreateAgentCommand::class)]
final readonly class CreateAgentHandler extends CommandHandler
{
    public function __construct(private ActorsApi $actors) {}

    /**
     * Creates the agent for the actor with the next number, and gives the actor its name.
     *
     * @param  Actor  $participant
     * @param  Account  $account
     * @param  CreateAgentData  $data
     * @return Generator<int, BusMessage, mixed, Agent>
     */
    public function handle(Actor $participant, Account $account, CreateAgentData $data): Generator
    {
        $agent = Agent::create($participant, $account, $data);

        yield $this->actors->updateActorCommand($agent->actor_id, $agent->actorData());
        yield new PushRootStatesCommand($agent->actor_id);

        return $agent;
    }
}
