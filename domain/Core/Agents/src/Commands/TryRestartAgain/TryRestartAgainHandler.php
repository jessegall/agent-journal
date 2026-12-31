<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\TryRestartAgain;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Jobs\RestartDroppedAgent;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentRestart;
use Generator;

#[Handles(TryRestartAgainCommand::class)]
final readonly class TryRestartAgainHandler extends CommandHandler
{
    /**
     * Puts the first try in line; nothing for an agent that came back meanwhile.
     *
     * @param  TryRestartAgainCommand  $command
     * @param  Agent  $agent
     * @return Generator<int, RestartDroppedAgent>
     */
    public function handle(TryRestartAgainCommand $command, Agent $agent): Generator
    {
        foreach (AgentRestart::query()->forActorId($agent->actor_id)->option() as $restart) {
            $restart->tryAgain();

            yield new RestartDroppedAgent($agent->actor_id);
        }
    }
}
