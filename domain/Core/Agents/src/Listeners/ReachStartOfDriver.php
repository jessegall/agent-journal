<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Events\AgentContainerStarted;
use Domain\Core\Agents\Turns\StartRecorder;

/**
 * Has the start of an agent go on to its driver once its container runs.
 */
final readonly class ReachStartOfDriver
{
    public function __construct(private StartRecorder $starts) {}

    /**
     * Records the step on the agent's start.
     */
    public function handle(AgentContainerStarted $started): void
    {
        $this->starts->reach($started->actorId, StartStep::StartDriver);
    }
}
