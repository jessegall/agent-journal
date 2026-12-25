<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ForceSubagentCleanUp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\CleanUp\AgentCleaner;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\StopReason;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentWorkEnder;
use Generator;

#[Handles(ForceSubagentCleanUpCommand::class)]
final readonly class ForceSubagentCleanUpHandler extends CommandHandler
{
    public function __construct(private AgentCleaner $cleaner, private AgentWorkEnder $ender) {}

    /**
     * Ends all work of the subagent first, so nothing uses its copy any more.
     *
     * @param  Agent  $agent
     * @param  Actor  $actor
     * @return Generator<int, StopProcessCommand|EndDriverRunCommand|MarkActorOfflineCommand, mixed, Agent>
     */
    public function handle(Agent $agent, Actor $actor): Generator
    {
        $agent->assertForcedBy($actor);

        foreach ($this->ender->commandsFor($agent->actor_id, StopReason::Requested) as $command) {
            yield $command;
        }

        $this->cleaner->forceCleanUp($agent->actor_id);

        $agent->dismissByForce();

        return $agent;
    }
}
