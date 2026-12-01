<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Data\AgentProjectAccessData;
use App\Agents\Enums\ProjectAccessSetting;
use App\Agents\Enums\ProjectAccessStatus;
use App\Agents\Values\ProjectAccessEdit;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Models\Agents\AgentProjectGrant;
use App\Models\Projects\Project;
use App\Projects\Values\WorkspacePlace;
use Illuminate\Database\Eloquent\Collection;

/**
 * The project access of each agent shown, read for all of them at once: for every project it holds or the owner
 * saved for it, the saved access beside the access its grant holds, and how far the saved access has come.
 */
final readonly class AgentProjectAccessRows
{
    /**
     * @param  Collection<int, Agent>  $agents
     * @return array<string, list<AgentProjectAccessData>>
     */
    public static function of(Collection $agents): array
    {
        $ids = array_values($agents->map(fn (Agent $agent) => $agent->id)->all());
        $grants = AgentProjectGrant::findOfAgents($ids);
        $desired = AgentProjectChange::findDesiredOfAgents($ids);
        $projectIds = [];

        foreach ([
            $grants,
            $desired,
        ] as $byAgent) {
            foreach ($byAgent as $byProject) {
                $projectIds = [
                    ...$projectIds,
                    ...array_keys($byProject),
                ];
            }
        }

        $labels = Project::resolveLabelsOf(array_values(array_unique($projectIds)));
        $rows = [];

        foreach ($ids as $agentId) {
            $agentGrants = $grants[$agentId] ?? [];
            $agentDesired = $desired[$agentId] ?? [];
            $agentProjects = array_unique([...array_keys($agentGrants), ...array_keys($agentDesired)]);
            sort($agentProjects);

            $rows[$agentId] = array_map(fn (string $projectId) => self::row(
                $projectId,
                $labels[$projectId] ?? '',
                $agentGrants[$projectId] ?? null,
                $agentDesired[$projectId] ?? null,
            ), $agentProjects);
        }

        return $rows;
    }

    private static function row(
        string $projectId,
        string $label,
        AgentProjectGrant|null $grant,
        AgentProjectChange|null $change,
    ): AgentProjectAccessData {
        $edit = $change?->edit;
        $effective = ProjectAccessSetting::ofGrant($grant);

        return AgentProjectAccessData::from([
            'projectId' => $projectId,
            'project' => $label,
            'desired' => $edit === null ? $effective : $edit->setting,
            'effective' => $effective,
            'status' => self::status($grant, $change),
            'place' => self::place($edit, $grant),
            'failureReason' => $change?->failure_reason,
        ]);
    }

    private static function status(AgentProjectGrant|null $grant, AgentProjectChange|null $change): ProjectAccessStatus
    {
        if ($change === null) {
            return ProjectAccessStatus::Saved;
        }

        if ($change->isFailed()) {
            return ProjectAccessStatus::Failed;
        }

        if ($change->edit->reduces($grant)) {
            return ProjectAccessStatus::Stopping;
        }

        return ProjectAccessStatus::Pending;
    }

    private static function place(ProjectAccessEdit|null $edit, AgentProjectGrant|null $grant): string|null
    {
        $workspace = $edit === null ? $grant?->workspace : $edit->workspace;

        if ($workspace === null) {
            return null;
        }

        return new WorkspacePlace($workspace->sourceType, $workspace->sourceId, $workspace->mode)->key();
    }
}
