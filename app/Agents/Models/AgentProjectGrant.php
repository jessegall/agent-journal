<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Enums\ProjectAccess;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Models\Project;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Data\FrozenGrant;
use App\Sessions\Data\FrozenWorkspace;
use App\Sessions\Events\AgentProjectGrantRevoked;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An agent's access to one project: the workspace it works in there and whether it may write. An agent holds one
 * grant per project at most; a project with no grant is off for it.
 *
 * @property string $id
 * @property string $agent_id
 * @property string $project_id
 * @property string $environment_id
 * @property ProjectSourceType $source_type
 * @property string $source_id
 * @property WorkspaceMode $mode
 * @property ProjectAccess $access
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Project $project
 *
 * @mixin \Eloquent
 */
final class AgentProjectGrant extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * The most grants a removed project ends at once.
     */
    private const int PROJECT_GRANT_LIMIT = 500;

    /**
     * The most projects one agent's start reaches.
     */
    private const int GRANT_LIMIT = 200;

    private const int PROJECTS_PER_AGENT_LIMIT = 100;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_type' => ProjectSourceType::class,
            'mode' => WorkspaceMode::class,
            'access' => ProjectAccess::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Grants the agent the workspace's project with this access, or changes the grant it already holds there.
     */
    public static function create(Agent $agent, ProjectWorkspace $workspace, ProjectAccess $access): self
    {
        $grant = self::findOneOfAgentIn($agent->id, $workspace->projectId) ?? new self();
        $grant->agent_id = $agent->id;
        $grant->project_id = $workspace->projectId;
        $grant->environment_id = $workspace->environmentId;
        $grant->source_type = $workspace->sourceType;
        $grant->source_id = $workspace->sourceId;
        $grant->mode = $workspace->mode;
        $grant->access = $access;
        $grant->saveAndAssert();

        return $grant;
    }

    // ----------[ Mutations ]----------

    /**
     * Ends the agent's access to the grant's project: the project is off for it from now on.
     */
    public function revoke(): void
    {
        $this->delete();
        $this->raise(new AgentProjectGrantRevoked($this->id, $this->agent_id, $this->project_id));
    }

    // ----------[ Accessors ]----------

    /**
     * The workspace the grant names, as a start freezes it.
     *
     * @return Attribute<ProjectWorkspace, never>
     */
    protected function workspace(): Attribute
    {
        return Accessor::get(fn () => new ProjectWorkspace(
            $this->project_id,
            $this->environment_id,
            $this->source_type,
            $this->source_id,
            $this->mode,
        ));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    // ----------[ Queries ]----------

    /**
     * How many grants each of these agents holds, by agent id, in one query; an agent with none is left out.
     *
     * @param  list<string>  $ids
     * @return array<string, int>
     */
    public static function resolveGrantCountsOfAgents(array $ids): array
    {
        return self::query()->ofAgents($ids)->countedByAgent()->limit(max(count($ids), 1))
            ->pluck('grants', 'agent_id')->map(fn ($count) => (int) $count)->all();
    }

    /**
     * The grants of each of these agents, by agent id and then by project id.
     *
     * @param  list<string>  $ids
     * @return array<string, array<string, self>>
     */
    public static function findOfAgents(array $ids): array
    {
        $grants = [];
        $limit = max(count($ids), 1) * self::PROJECTS_PER_AGENT_LIMIT;

        foreach (self::query()->ofAgents($ids)->limit($limit)->get() as $grant) {
            $grants[$grant->agent_id][$grant->project_id] = $grant;
        }

        return $grants;
    }

    /**
     * The agent's grants in these projects, by project id; a project with none is off for it.
     *
     * @param  list<string>  $ids
     * @return array<string, self>
     */
    public static function findOfAgentIn(string $agentId, array $ids): array
    {
        return self::query()->ofAgent($agentId)->inProjects($ids)->limit(max(count($ids), 1))->get()
            ->keyBy('project_id')->all();
    }

    /**
     * Every project the agent may reach, frozen as its next start holds them.
     *
     * @return list<FrozenGrant>
     */
    public static function resolveFrozenOfAgent(Agent $agent): array
    {
        $grants = self::query()->ofAgent($agent->id)->byProject()->with('project')
            ->limit(self::GRANT_LIMIT)->get()
            ->map(fn (self $grant) => FrozenGrant::from([
                'workspace' => FrozenWorkspace::ofWorkspace($grant->workspace, $agent->actorId()),
                'access' => $grant->access,
                'folderName' => $grant->project->folder_name,
            ]));

        return array_values($grants->all());
    }

    /**
     * Every grant of the project, of every agent.
     *
     * @return list<self>
     */
    public static function findOfProject(string $projectId): array
    {
        return array_values(self::query()->inProject($projectId)->limit(self::PROJECT_GRANT_LIMIT)->get()->all());
    }

    public static function findOneOfAgentIn(string $agentId, string $projectId): self|null
    {
        return self::query()->ofAgent($agentId)->inProject($projectId)->first();
    }

    /**
     * The workspace of each grant of these ids, by grant id.
     *
     * @param  list<string>  $ids
     * @return array<string, ProjectWorkspace>
     */
    public static function resolveWorkspacesOf(array $ids): array
    {
        return self::query()->whereKey($ids)->limit(max(count($ids), 1))->get()
            ->mapWithKeys(fn (self $grant) => [$grant->id => $grant->workspace])->all();
    }

    /**
     * The workspace of the grant of this id.
     */
    public static function resolveWorkspaceOf(string $id): ProjectWorkspace
    {
        return self::query()->findOrFail($id)->workspace;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAgent(Builder $query, string $agentId): void
    {
        $query->where('agent_id', $agentId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byProject(Builder $query): void
    {
        $query->orderBy('project_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function inProjects(Builder $query, array $ids): void
    {
        $query->whereIn('project_id', $ids);
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function ofAgents(Builder $query, array $ids): void
    {
        $query->whereIn('agent_id', $ids);
    }

    /**
     * One row per agent with how many grants it holds, as grants.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function countedByAgent(Builder $query): void
    {
        $query->groupBy('agent_id')->selectRaw('agent_id, count(*) as grants');
    }
}
