<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CleanUpAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\StopReason;
use Domain\Core\Agents\CleanUp\StartedAgentCleaner;
use Domain\Core\Agents\Data\CleanUpAgentData;
use Domain\Core\Agents\Models\Agent;
use Generator;

#[Handles(CleanUpAgentCommand::class)]
final readonly class CleanUpAgentHandler extends CommandHandler
{
    public function __construct(private StartedAgentCleaner $cleaner) {}

    /**
     * Cleans up after the child agent unless something keeps it, and takes it out of the lists. A copy that only what
     * was found in it keeps is looked at anew instead, and goes once nothing is in the way.
     *
     * @param  Agent  $agent
     * @param  CleanUpAgentData  $data
     * @param  Actor  $actor
     * @return Generator<int, StopProcessCommand, mixed, Agent>
     */
    public function handle(Agent $agent, CleanUpAgentData $data, Actor $actor): Generator
    {
        $agent->assertCleanableBy($actor);

        if ($this->cleaner->askForLook($agent, $actor, $data->lostFiles)) {
            return $agent;
        }

        $this->cleaner->retire($agent, $data->lostFiles);

        // After the clean-up, so a refused one stops nothing.
        foreach ($agent->pendingProcesses() as $process) {
            yield new StopProcessCommand($process->id, StopReason::CleanedUp);
        }

        return $agent;
    }
}
