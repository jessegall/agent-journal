<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RetireSubagent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\CleanUp\SubagentCleaner;
use Domain\Core\Agents\Models\Agent;

#[Handles(RetireSubagentCommand::class)]
final readonly class RetireSubagentHandler extends CommandHandler
{
    public function __construct(private SubagentCleaner $cleaner) {}

    /**
     * Cleans up after the subagent and takes it out of the lists.
     */
    public function handle(Agent $agent): Agent
    {
        $this->cleaner->retire($agent);

        return $agent;
    }
}
