<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RetireAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\StopReason;
use Domain\Core\Agents\CleanUp\StartedAgentCleaner;
use Domain\Core\Agents\Data\CleanUpAgentData;
use Domain\Core\Agents\Models\Agent;
use Generator;

#[Handles(RetireAgentCommand::class)]
final readonly class RetireAgentHandler extends CommandHandler
{
    public function __construct(private StartedAgentCleaner $cleaner) {}

    /**
     * Cleans up after the child agent and takes it out of the lists.
     *
     * @param  Agent  $agent
     * @param  CleanUpAgentData  $data
     * @return Generator<int, StopProcessCommand, mixed, Agent>
     */
    public function handle(Agent $agent, CleanUpAgentData $data): Generator
    {
        $this->cleaner->retire($agent, $data->lostFiles);

        // After the clean-up, so a refused one stops nothing.
        foreach ($agent->pendingProcesses() as $process) {
            yield new StopProcessCommand($process->id, StopReason::CleanedUp);
        }

        return $agent;
    }
}
