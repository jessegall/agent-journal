<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Data\AgentWorkspaceData;
use App\Models\Agents\Agent;
use App\Models\Projects\Environment;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectBinding;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\ProjectDirectory;
use Illuminate\Database\Eloquent\Collection;

/**
 * The workspace summary of each agent shown, read for all of them at once: its project, environment and machine,
 * and its mode and worktree branch, from the choice frozen when it was made.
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

        $projects = Project::query()->whereKey($agents->pluck('project_id')->unique()->all())->limit($limit)->get()
            ->keyBy('id');

        $environments = Environment::query()->acrossProjects()
            ->whereKey($agents->pluck('environment_id')->unique()->all())->limit($limit)->get()->keyBy('id');

        $bindingIds = $agents->filter(fn (Agent $agent) => $agent->source_type === ProjectSourceType::Binding)
            ->pluck('source_id')->unique()->all();

        $bindings = ProjectBinding::query()->acrossProjects()->whereKey($bindingIds)->limit($limit)->get()->keyBy('id');

        $summaries = [];

        foreach ($agents as $agent) {
            $workspace = $agent->chosenWorkspace()->get();

            $summaries[$agent->id] = new AgentWorkspaceData(
                (string) $projects->get($agent->project_id)?->label,
                (string) $environments->get($agent->environment_id)?->label,
                $workspace->sourceType === ProjectSourceType::Binding
                    ? (string) $bindings->get($workspace->sourceId)?->machine_label
                    : ProjectDirectory::INSTALLATION_MACHINE,
                $workspace->mode,
                $workspace->mode === WorkspaceMode::Worktree
                    ? "journal/{$workspace->environmentId}/{$agent->id}"
                    : null,
            );
        }

        return $summaries;
    }
}
