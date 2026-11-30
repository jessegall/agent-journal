<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Data\AgentWorkspaceData;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectGrant;
use App\Models\Projects\Environment;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectBinding;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\ProjectDirectory;
use Illuminate\Database\Eloquent\Collection;

/**
 * The workspace summary of each agent shown, read for all of them at once: its project, environment and machine,
 * and its mode and worktree branch, from the agent's chosen workspace.
 */
final readonly class AgentWorkspaces
{
    /**
     * @param  Collection<int, Agent>  $agents
     * @return array<string, AgentWorkspaceData>
     */
    public static function summariesOf(Collection $agents): array
    {
        $limit = max($agents->count(), 1);

        $grants = AgentProjectGrant::query()->whereKey($agents->pluck('current_grant_id')->filter()->all())
            ->limit($limit)->get()->keyBy('id');

        $agentIds = array_values($agents->map(fn (Agent $agent) => $agent->id)->all());
        $grantCounts = AgentProjectGrant::resolveGrantCountsOfAgents($agentIds);

        $projects = Project::query()->whereKey($grants->pluck('project_id')->unique()->all())->limit($limit)->get()
            ->keyBy('id');

        $environments = Environment::query()->acrossProjects()
            ->whereKey($grants->pluck('environment_id')->unique()->all())->limit($limit)->get()->keyBy('id');

        $bindingIds = $grants
            ->filter(fn (AgentProjectGrant $grant) => $grant->source_type === ProjectSourceType::Binding)
            ->pluck('source_id')->unique()->all();

        $bindings = ProjectBinding::query()->acrossProjects()->whereKey($bindingIds)->limit($limit)->get()->keyBy('id');

        $summaries = [];

        foreach ($agents as $agent) {
            $grant = $grants->get((string) $agent->current_grant_id);

            if ($grant === null) {
                continue;
            }

            $workspace = $grant->workspace;

            $summaries[$agent->id] = AgentWorkspaceData::from([
                'project' => (string) $projects->get($workspace->projectId)?->label,
                'projectId' => $workspace->projectId,
                'sourceType' => $workspace->sourceType,
                'sourceId' => $workspace->sourceId,
                'environment' => (string) $environments->get($workspace->environmentId)?->label,
                'machine' => $workspace->sourceType === ProjectSourceType::Binding
                    ? (string) $bindings->get($workspace->sourceId)?->machine_label
                    : ProjectDirectory::INSTALLATION_MACHINE,
                'mode' => $workspace->mode,
                'branch' => $workspace->mode === WorkspaceMode::Worktree
                    ? "journal/{$workspace->environmentId}/{$agent->id}"
                    : null,
                'grantCount' => $grantCounts[$agent->id] ?? 0,
            ]);
        }

        return $summaries;
    }
}
