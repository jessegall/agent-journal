<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CleanUpSubagent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\CleanUp\SubagentCleaner;
use Domain\Core\Agents\Data\CleanUpSubagentData;
use Domain\Core\Agents\Models\Agent;

#[Handles(CleanUpSubagentCommand::class)]
final readonly class CleanUpSubagentHandler extends CommandHandler
{
    public function __construct(private SubagentCleaner $cleaner) {}

    /**
     * Cleans up after the subagent unless something keeps it, and takes it out of the lists.
     */
    public function handle(Agent $agent, CleanUpSubagentData $data, Actor $actor): Agent
    {
        $agent->assertCleanableBy($actor);

        $this->cleaner->retire($agent, $data->lostFiles);

        return $agent;
    }
}
