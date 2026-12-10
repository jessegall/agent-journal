<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordRunningTool;

use App\Agents\Enums\RunningToolStep;
use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * Starts, finishes or clears the agent's running tool call.
 */
final readonly class RecordRunningToolHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('runningTool')]
        private AgentResolver $agent,

    ) {}

    public function handle(RecordRunningToolCommand $command): void
    {
        $agent = $this->agent->resolve();

        $change = $command->change;

        match ($change->step) {
            RunningToolStep::Start => $agent->startTool($change->startedLine()),
            RunningToolStep::Finish => $agent->finishTool(),
            RunningToolStep::Clear => $agent->clearTool(),
        };
    }
}
