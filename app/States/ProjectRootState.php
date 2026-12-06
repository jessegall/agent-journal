<?php

declare(strict_types=1);

namespace App\States;

use App\Resolvers\Sessions\SessionProjectResolver;
use App\Sessions\Events\SessionProjectAdmitted;
use App\States\Attributes\StateType;
use App\States\StartPayloads\ProjectStart;
use Generator;

#[StateType('core.projects.root', schemaVersion: 1)]
final class ProjectRootState extends SessionRootState
{
    /**
     * @return Generator<int, AgentState>
     */
    public function onSessionProjectAdmitted(SessionProjectAdmitted $event): Generator
    {
        if ($event->sessionId !== $this->target->sessionId || ! SessionProjectResolver::hasVersion($event->version)->resolve()) {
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
}
