<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\DriverRunStarted;
use Domain\Chat\Support\AgentActivityFeed;

/**
 * Clears what an agent ran when its next turn starts, so its status line never shows the last turn's command.
 */
final readonly class ClearAgentActivity implements DisplayOnly
{
    public function __construct(private AgentActivityFeed $feed) {}

    /**
     * Clears the activities kept for the run that started.
     */
    public function handle(DriverRunStarted $started): void
    {
        $this->feed->clear(new RunOrigin($started->runId, $started->actorId, $started->subject));
    }
}
