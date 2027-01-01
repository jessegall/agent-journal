<?php

declare(strict_types=1);

namespace Domain\Artifacts\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\QueryLimit;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use Domain\Artifacts\Commands\EndArtifactProgress\EndArtifactProgressCommand;
use Domain\Artifacts\Models\Artifact;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentDismissed;
use Domain\Core\Agents\Events\AgentDroppedOut;
use Domain\Core\Agents\Events\AgentGivenUp;
use Domain\Core\Agents\Events\AgentStopRequested;

/**
 * Ends the marks of an agent that was stopped, failed or was cleaned up.
 */
final readonly class EndProgressOfStoppedAgent
{
    public function __construct(private CommandBus $commands) {}

    public function handle(
        AgentStopRequested|DriverRunStopRequested|AgentDroppedOut|AgentGivenUp|AgentDismissed|AgentDeleted $event,
    ): void {
        $marked = Artifact::query()->inProgressBy($event->actorId)->limit(QueryLimit::RECORD_LIMIT)->pluck('id');

        foreach ($marked as $artifactId) {
            $this->commands->dispatch(new EndArtifactProgressCommand($artifactId));
        }
    }
}
