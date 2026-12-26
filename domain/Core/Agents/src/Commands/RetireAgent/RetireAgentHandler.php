<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RetireAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\CleanUp\StartedAgentCleaner;
use Domain\Core\Agents\Models\Agent;

#[Handles(RetireAgentCommand::class)]
final readonly class RetireAgentHandler extends CommandHandler
{
    public function __construct(private StartedAgentCleaner $cleaner) {}

    /**
     * Cleans up after the child agent and takes it out of the lists.
     */
    public function handle(Agent $agent): Agent
    {
        $this->cleaner->retire($agent);

        return $agent;
    }
}
