<?php

declare(strict_types=1);

namespace App\States;

use App\Sessions\Events\SessionProjectAdmitted;
use App\Sessions\Models\SessionProject;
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
        if ($event->sessionId !== $this->target->sessionId || ! SessionProject::hasVersion($event->version)) {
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
