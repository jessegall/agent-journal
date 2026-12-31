<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StopAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentStopAccess;
use Generator;

#[Handles(StopAgentCommand::class)]
final readonly class StopAgentHandler extends CommandHandler
{
    public function __construct(private DriverRunStore $runs, private AgentStopAccess $access) {}

    /**
     * Requests a stop of each turn the agent works on; the agent keeps its tasks.
     *
     * @param  StopAgentCommand  $command
     * @param  Actor  $actor
     * @param  Agent  $agent
     * @return Generator<int, StopDriverRunCommand, mixed, void>
     */
    public function handle(StopAgentCommand $command, Actor $actor, Agent $agent): Generator
    {
        $open = $this->runs->findMany(DriverRunFilters::byActors($agent->actor_id)->open());

        $this->access->requireStop($actor, $agent->actor_id, $open);

        $agent->noteStopRequested();

        $agent->forgetStop();

        foreach ($open as $run) {
            if ($run->isInTurn && ! $run->waitsForMessage()) {
                yield new StopDriverRunCommand($run->id, $command->work);
            }
        }
    }
}
