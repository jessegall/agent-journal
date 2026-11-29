<?php

declare(strict_types=1);

namespace App\Models\Agents;

use App\Agents\Enums\AgentProjectChangeStage;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Concerns\BoundedReads;
use App\Events\Sessions\AgentProjectChangeApplied;
use App\Events\Sessions\AgentProjectChangeFailed;
use App\Events\Sessions\AgentProjectChangeRequested;
use App\Events\Sessions\AgentProjectChangeReplaced;
use App\Events\Sessions\AgentProjectChangeCancelled;
use App\Models\Support\JournalModel;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Values\NoProject;
use App\Projects\Values\ProjectWorkspace;
use App\Sessions\Enums\SessionStatus;
use App\Values\ProjectOwner;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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
 */
final class AgentProjectChange extends JournalModel
{
    use BoundedReads;

    /** @return array<string, string> */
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

    public function markApplied(): void
    {
        $this->finish(AgentProjectChangeStage::Applied, null);
        $this->raise(new AgentProjectChangeApplied($this->id, $this->agent_id));
    }

    public function fail(string $reason): void
    {
        $this->finish(AgentProjectChangeStage::Failed, $reason);
        $this->raise(new AgentProjectChangeFailed($this->id, $this->agent_id, $reason));
    }

    public function replace(): void
    {
        $this->finish(AgentProjectChangeStage::Replaced, null);
        $this->raise(new AgentProjectChangeReplaced($this->id, $this->agent_id));
    }

    public function cancel(): void
    {
        $this->finish(AgentProjectChangeStage::Cancelled, null);
        $this->raise(new AgentProjectChangeCancelled($this->id, $this->agent_id));
    }

    private function finish(AgentProjectChangeStage $stage, string|null $reason): void
    {
        if (! $this->isPending()) {
            throw AgentProjectChangeRefused::finished($this->id, $this->stage);
        }

        $this->stage = $stage;
        $this->failure_reason = $reason;
        $this->saveAndAssert();
    }

    // ----------[ Predicates ]----------

    public function isPending(): bool
    {
        return $this->stage === AgentProjectChangeStage::Pending;
    }

    public function hasEndedAwaitedSession(): bool
    {
        return $this->session()->where('status', SessionStatus::Ended)->exists();
    }

    // ----------[ Answers ]----------

    public function targetOwner(): ProjectOwner
    {
        return $this->project_id === null ? ProjectOwner::global() : ProjectOwner::ofProject($this->project_id);
    }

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

    // ----------[ Relations ]----------

    /** @return BelongsTo<AgentSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AgentSession::class);
    }

    // ----------[ Queries ]----------

    /**
     * @param  list<string>  $agentIds
     * @return array<string, self>
     */
    public static function latestOfAgents(array $agentIds): array
    {
        return self::query()
            ->whereIn('agent_project_changes.agent_id', $agentIds)
            ->leftJoin('projects', 'projects.id', '=', 'agent_project_changes.project_id')
            ->select('agent_project_changes.*', 'projects.label as target_label')
            ->distinct('agent_project_changes.agent_id')
            ->orderBy('agent_project_changes.agent_id')
            ->orderByDesc('agent_project_changes.id')
            ->limit(count($agentIds))
            ->get()
            ->keyBy('agent_id')
            ->all();
    }

    public function waitingLine(string|null $project): string|null
    {
        if (! $this->isPending()) {
            return null;
        }

        $current = $project === null ? 'No project' : "In {$project}";
        $next = $this->target_label === null ? 'has no project' : "moves to {$this->target_label}";

        return "{$current} until its session ends, then {$next}";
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
        return self::query()->pending()->where('session_id', $sessionId)->first();
    }

    /** @return list<self> */
    public static function findReadyToApply(int $limit): array
    {
        return self::query()
            ->pending()
            ->whereHas('session', fn (Builder $query) => $query->where('status', SessionStatus::Ended))
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->all();
    }

    // ----------[ Scopes ]----------

    /** @param Builder<self> $query */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('stage', AgentProjectChangeStage::Pending);
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function ofAgent(Builder $query, string $agentId): void
    {
        $query->where('agent_id', $agentId);
    }
}
