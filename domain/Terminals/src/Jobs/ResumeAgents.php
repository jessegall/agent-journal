<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Core\Agents\Contracts\AgentsApi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Delay;

/**
 * Has the agents that stopped with an agent go on, now that its terminal is open again. It waits a moment, as their
 * programs end only after they saw that the terminal was gone.
 */
#[Delay(self::DELAY_SECONDS)]
final readonly class ResumeAgents implements Job, ShouldQueue
{
    private const int DELAY_SECONDS = 15;

    public function __construct(public string $parentActorId) {}

    /**
     * Has the agent go on, with those that stopped with it.
     */
    public function handle(AgentsApi $agents): void
    {
        $agents->goOnAfterStop($this->parentActorId);
    }
}
