<?php

declare(strict_types=1);

namespace Domain\Core\Agents\CleanUp;

use App\Engine\Bus\Contracts\CommandBus;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Commands\RetireSubagent\RetireSubagentCommand;
use Domain\Core\Agents\Models\Agent;

/**
 * Cleans up after the subagents nobody needs any more, unless something keeps them.
 */
final readonly class SubagentRetirer
{
    public function __construct(
        private DoneSubagentReader $subagents,
        private SubagentCleaner $cleaner,
        private CommandBus $commands,
    ) {}

    /**
     * Retires those that are quiet since the time, at most the number. One that fails holds up none of the others.
     */
    public function retireQuietSince(CarbonInterface $quietSince, int $limit): void
    {
        foreach ($this->subagents->quietSince($quietSince, $limit) as $subagent) {
            rescue(fn () => $this->retire($subagent));
        }
    }

    /**
     * Retires the subagent unless something keeps it.
     */
    private function retire(Agent $subagent): void
    {
        if ($this->cleaner->statusFor($subagent)->isFree()) {
            $this->commands->dispatch(new RetireSubagentCommand($subagent->id));
        }
    }
}
