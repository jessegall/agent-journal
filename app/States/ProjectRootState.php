<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Models\Agent;
use App\Projects\Models\Project;
use App\Sessions\Events\SessionProjectAdmitted;
use App\States\Attributes\StateType;
use App\States\Data\StackTarget;
use App\States\StartPayloads\ProjectStart;
use Generator;

#[StateType('core.projects.root', schemaVersion: 1)]
final class ProjectRootState extends SessionRootState
{
    /** @return Generator<int, AgentState> */
    public function onSessionProjectAdmitted(SessionProjectAdmitted $event): Generator
    {
        if ($event->sessionId === $this->target->sessionId) {
            yield new ProjectState(self::startFor($this->target, $event->projectId));
        }
    }

    public static function startFor(StackTarget $target, string $projectId): ProjectStart
    {
        $folder = Project::resolveContainerFolderOf($projectId);
        $revision = Agent::findExisting($target->agentId)->project_revision;

        return new ProjectStart($target, $projectId, $folder, $revision);
    }
}
