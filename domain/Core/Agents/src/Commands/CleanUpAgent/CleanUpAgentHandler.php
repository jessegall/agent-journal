<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CleanUpAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\CleanUp\StartedAgentCleaner;
use Domain\Core\Agents\Data\CleanUpAgentData;
use Domain\Core\Agents\Models\Agent;

#[Handles(CleanUpAgentCommand::class)]
final readonly class CleanUpAgentHandler extends CommandHandler
{
    public function __construct(private StartedAgentCleaner $cleaner) {}

    /**
     * Cleans up after the child agent unless something keeps it, and takes it out of the lists.
     */
    public function handle(Agent $agent, CleanUpAgentData $data, Actor $actor): Agent
    {
        $agent->assertCleanableBy($actor);

        $this->cleaner->retire($agent, $data->lostFiles);

        return $agent;
    }
}
