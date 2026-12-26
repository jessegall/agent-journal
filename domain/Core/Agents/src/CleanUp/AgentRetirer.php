<?php

declare(strict_types=1);

namespace Domain\Core\Agents\CleanUp;

use App\Engine\Bus\Contracts\CommandBus;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Commands\RetireAgent\RetireAgentCommand;
use Domain\Core\Agents\Models\Agent;

/**
 * Cleans up after the child agents nobody needs any more, unless something keeps them.
 */
final readonly class AgentRetirer
{
    public function __construct(
        private DoneAgentReader $children,
        private StartedAgentCleaner $cleaner,
        private CommandBus $commands,
    ) {}

    /**
     * Retires those that are quiet since the time, at most the number. One that fails holds up none of the others.
     */
    public function retireQuietSince(CarbonInterface $quietSince, int $limit): void
    {
        foreach ($this->children->quietSince($quietSince, $limit) as $child) {
            rescue(fn () => $this->retire($child));
        }
    }

    /**
     * Retires the child agent unless something keeps it.
     */
    private function retire(Agent $child): void
    {
        if ($this->cleaner->statusFor($child)->isFree()) {
            $this->commands->dispatch(new RetireAgentCommand($child->id));
        }
    }
}
