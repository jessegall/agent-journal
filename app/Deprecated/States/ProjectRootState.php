<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Data\SessionProjectVersion;
use App\Deprecated\Sessions\Events\SessionProjectAdmitted;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\StartPayloads\ProjectStart;
use Generator;
use App\Deprecated\States\SessionRootState;
use App\Deprecated\States\ProjectState;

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
