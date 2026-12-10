<?php

declare(strict_types=1);

namespace App\States;

use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Data\SessionProjectVersion;
use App\Sessions\Events\SessionProjectAdmitted;
use App\States\Attributes\StateType;
use App\States\StartPayloads\ProjectStart;
use Generator;

/**
 * @deprecated
 */
#[StateType('core.projects.root', schemaVersion: 1)]
final class ProjectRootState extends SessionRootState
{
    /**
     * @return Generator<int, AgentState>
     */
    public function onSessionProjectAdmitted(SessionProjectAdmitted $event): Generator
    {
        if (! $this->hasCurrentProject($event->sessionId, $event->version)) {
            return;
        }

        $version = $event->version;

        yield new ProjectState(new ProjectStart(
            $this->target,
            $event->projectId,
            $event->folder,
            $version->revision,
            $version->recordId,
        ));
    }

    private function hasCurrentProject(string $sessionId, SessionProjectVersion $version): bool
    {
        return $sessionId === $this->target->sessionId
            && AgentSessionResolver::one($version->sessionId)->resolve()->holdsProjectVersion($version);
    }
}
