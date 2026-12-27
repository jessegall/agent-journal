<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

/**
 * Has a terminal start again the agents whose start got lost, and ends those that never started.
 */
final readonly class LostStarts
{
    public function __construct(private LocalAgentQueue $agents, private TerminalRunEnder $runEnder) {}

    /**
     * Ends the runs of the agents this agent started and the terminal gave up on.
     */
    public function endFor(string $actorId): void
    {
        foreach ($this->agents->sendAgainWhenLost($actorId) as $agent) {
            $this->runEnder->end($agent->token, __('terminals.started_agent.never_started'));
        }
    }
}
