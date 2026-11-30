<?php

declare(strict_types=1);

namespace App\Models\Agents;

use App\Agents\Enums\AgentProjectChangeStage;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Events\Sessions\AgentProjectChangeApplied;
use App\Events\Sessions\AgentProjectChangeCancelled;
use App\Events\Sessions\AgentProjectChangeFailed;
use App\Events\Sessions\AgentProjectChangeReplaced;
use App\Events\Sessions\AgentProjectChangeRequested;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Values\NoProject;
use App\Projects\Values\ProjectWorkspace;
use App\Records\Contracts\ReadableModel;
use App\Values\ProjectOwner;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $agent_id
 * @property string $request_id
 * @property string|null $session_id
 * @property string|null $project_id
 * @property string|null $environment_id
 * @property ProjectSourceType|null $source_type
 * @property string|null $source_id
 * @property WorkspaceMode|null $workspace_mode
 * @property AgentProjectChangeStage $stage
 * @property string|null $failure_reason
 * @property string|null $target_label
 * @property-read ProjectOwner $target_owner
 */
final class AgentProjectChange extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage' => AgentProjectChangeStage::class,
            'source_type' => ProjectSourceType::class,
            'workspace_mode' => WorkspaceMode::class,
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(
        Agent $agent,
        string $requestId,
        ProjectWorkspace|NoProject $workspace,
        AgentSession|null $session,
    ): self {
        $change = new self();
        $change->agent_id = $agent->id;
        $change->request_id = $requestId;
        $change->session_id = $session?->id;
        $change->stage = AgentProjectChangeStage::Pending;

        if ($workspace instanceof ProjectWorkspace) {
            $change->project_id = $workspace->projectId;
            $change->environment_id = $workspace->environmentId;
            $change->source_type = $workspace->sourceType;
            $change->source_id = $workspace->sourceId;
            $change->workspace_mode = $workspace->mode;
        }

        $change->saveAndAssert();
        $change->raise(new AgentProjectChangeRequested($change->id, $agent->id));

        return $change;
    }

    // ----------[ Mutations ]----------

    /**
     * Records that the agent moved to the requested workspace.
     */
    public function markApplied(): void
    {
        $this->setFinished(AgentProjectChangeStage::Applied, null);
        $this->saveAndAssert();
        $this->raise(new AgentProjectChangeApplied($this->id, $this->agent_id));
    }

    /**
     * Records why the requested workspace could not be applied.
     */
    public function fail(string $reason): void
    {
        $this->setFinished(AgentProjectChangeStage::Failed, $reason);
        $this->saveAndAssert();
        $this->raise(new AgentProjectChangeFailed($this->id, $this->agent_id, $reason));
    }

    /**
     * Closes the request when a newer one takes its place.
     */
    public function replace(): void
    {
        $this->setFinished(AgentProjectChangeStage::Replaced, null);
        $this->saveAndAssert();
        $this->raise(new AgentProjectChangeReplaced($this->id, $this->agent_id));
    }

    /**
     * Closes the request when the owner takes it back.
     */
    public function cancel(): void
    {
        $this->setFinished(AgentProjectChangeStage::Cancelled, null);
        $this->saveAndAssert();
        $this->raise(new AgentProjectChangeCancelled($this->id, $this->agent_id));
    }

    private function setFinished(AgentProjectChangeStage $stage, string|null $reason): void
    {
        $this->assertPending();
        $this->stage = $stage;
        $this->failure_reason = $reason;
    }

    // ----------[ Predicates ]----------

    public function isPending(): bool
    {
        return $this->stage === AgentProjectChangeStage::Pending;
    }

    public function hasEndedAwaitedSession(): bool
    {
        return $this->session()->ended()->exists();
    }

    // ----------[ Transformers ]----------

    public function targetWorkspace(): ProjectWorkspace|NoProject
    {
        if ($this->project_id === null) {
            return new NoProject();
        }

        assert($this->environment_id !== null);
        assert($this->source_type !== null);
        assert($this->source_id !== null);
        assert($this->workspace_mode !== null);

        return new ProjectWorkspace(
            $this->project_id,
            $this->environment_id,
            $this->source_type,
            $this->source_id,
            $this->workspace_mode,
        );
    }

    // ----------[ Answers ]----------

    public function waitingLine(string|null $project): string|null
    {
        if (! $this->isPending()) {
            return null;
        }

        $current = $project === null ? 'No project' : "In {$project}";
        $next = $this->target_label === null ? 'has no project' : "moves to {$this->target_label}";

        return "{$current} until its session ends, then {$next}";
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<ProjectOwner, never>
     */
    protected function targetOwner(): Attribute
    {
        return Accessor::get(fn () => $this->project_id === null
            ? ProjectOwner::global()
            : ProjectOwner::ofProject($this->project_id));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<AgentSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AgentSession::class);
    }

    // ----------[ Asserts ]----------

    private function assertPending(): void
    {
        if (! $this->isPending()) {
            throw AgentProjectChangeRefused::finished($this->id, $this->stage);
        }
    }

    // ----------[ Queries ]----------

    /**
     * @param  list<string>  $ids
     * @return array<string, self>
     */
    public static function findLatestOfAgents(array $ids): array
    {
        return self::query()
            ->forAgents($ids)
            ->latestWithTarget()
            ->limit(count($ids))
            ->get()
            ->keyBy('agent_id')
            ->all();
    }

    public static function findOpenOf(string $agentId): self|null
    {
        return self::query()->pending()->ofAgent($agentId)->first();
    }

    public static function findLockedOpenOf(string $agentId): self|null
    {
        return self::query()->pending()->ofAgent($agentId)->lockForUpdate()->first();
    }

    public static function findWaitingFor(string $sessionId): self|null
    {
        return self::query()->pending()->awaiting($sessionId)->first();
    }

    /**
     * @return list<self>
     */
    public static function findReadyToApply(int $limit): array
    {
        return array_values(self::query()
            ->pending()
            ->afterSessionEnd()
            ->limit($limit)
            ->get()
            ->all());
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('stage', AgentProjectChangeStage::Pending);
    }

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
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function forAgents(Builder $query, array $ids): void
    {
        $query->whereIn('agent_project_changes.agent_id', $ids);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function latestWithTarget(Builder $query): void
    {
        $query->leftJoin('projects', 'projects.id', '=', 'agent_project_changes.project_id')
            ->select('agent_project_changes.*', 'projects.label as target_label')
            ->distinct('agent_project_changes.agent_id')
            ->orderBy('agent_project_changes.agent_id')
            ->orderByRaw('(agent_project_changes.stage = ?) DESC', [AgentProjectChangeStage::Pending->value])
            ->orderByDesc('agent_project_changes.created_at')
            ->orderByDesc('agent_project_changes.id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function awaiting(Builder $query, string $sessionId): void
    {
        $query->where('session_id', $sessionId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function afterSessionEnd(Builder $query): void
    {
        $query->whereHas('session', fn (Builder $sessions) => $sessions->ended())->orderBy('id');
    }
}
