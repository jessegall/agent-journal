<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Data\ProjectAccessEdit;
use App\Agents\Enums\AgentProjectChangeStage;
use App\Agents\Enums\ProjectAccessSetting;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Data\ProjectWorkspace;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Events\AgentProjectChangeApplied;
use App\Sessions\Events\AgentProjectChangeCancelled;
use App\Sessions\Events\AgentProjectChangeFailed;
use App\Sessions\Events\AgentProjectChangeReplaced;
use App\Sessions\Events\AgentProjectChangeRequested;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The owner's desired access of an agent to one project. It waits while a session of the agent runs, is applied to
 * the agent's grant once none does, and keeps its reason when applying it failed, so the owner can retry it.
 *
 * @property string $id
 * @property string $agent_id
 * @property string $request_id
 * @property string|null $session_id
 * @property string $project_id
 * @property ProjectAccessSetting $access
 * @property string|null $environment_id
 * @property ProjectSourceType|null $source_type
 * @property string|null $source_id
 * @property WorkspaceMode|null $workspace_mode
 * @property AgentProjectChangeStage $stage
 * @property string|null $failure_reason
 * @property string|null $target_label
 * @property-read ProjectAccessEdit $edit
 */
final class AgentProjectChange extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    private const int PROJECTS_PER_AGENT_LIMIT = 100;

    /**
     * The most waiting changes a removed project cancels at once.
     */
    private const int OPEN_IN_PROJECT_LIMIT = 500;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage' => AgentProjectChangeStage::class,
            'access' => ProjectAccessSetting::class,
            'source_type' => ProjectSourceType::class,
            'workspace_mode' => WorkspaceMode::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Records the owner's edit, waiting for the session given or for none.
     */
    public static function create(
        Agent $agent,
        string $requestId,
        ProjectAccessEdit $edit,
        AgentSession|null $session,
    ): self {
        $change = new self();
        $change->agent_id = $agent->id;
        $change->request_id = $requestId;
        $change->session_id = $session?->id;
        $change->project_id = $edit->projectId;
        $change->access = $edit->setting;
        $change->stage = AgentProjectChangeStage::Pending;

        if ($edit->workspace !== null) {
            $change->environment_id = $edit->workspace->environmentId;
            $change->source_type = $edit->workspace->sourceType;
            $change->source_id = $edit->workspace->sourceId;
            $change->workspace_mode = $edit->workspace->mode;
        }

        $change->saveAndAssert();
        $change->raise(new AgentProjectChangeRequested($change->id, $agent->id));

        return $change;
    }

    // ----------[ Mutations ]----------

    /**
     * Records why the desired access could not be applied; it stays the owner's desired access until a newer edit.
     */
    public function fail(string $reason): void
    {
        $this->setFinished(AgentProjectChangeStage::Failed, $reason);
        $this->saveAndAssert();
        $this->raise(new AgentProjectChangeFailed($this->id, $this->agent_id, $reason));
    }

    /**
     * Closes the edit when a newer one of the same project takes its place.
     */
    public function replace(): void
    {
        $this->setFinished(AgentProjectChangeStage::Replaced, null);
        $this->saveAndAssert();
        $this->raise(new AgentProjectChangeReplaced($this->id, $this->agent_id));
    }

    /**
     * Records that the change took effect once the session it waited for left.
     */
    public function apply(): void
    {
        $this->setFinished(AgentProjectChangeStage::Applied, null);
        $this->saveAndAssert();
        $this->raise(new AgentProjectChangeApplied($this->id, $this->agent_id));
    }

    /**
     * Closes the edit when the owner sets the project back to the access the agent holds.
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

    public function isFailed(): bool
    {
        return $this->stage === AgentProjectChangeStage::Failed;
    }

    /**
     * Whether the host proved that nothing of the awaited session runs any more; an end the journal only inferred
     * leaves the old access possibly usable, so the change keeps waiting.
     */
    public function hasConfirmedAwaitedExit(): bool
    {
        return $this->session()->ended()->exists();
    }

    // ----------[ Answers ]----------

    /**
     * The line an agent row shows while the edit waits for the session to end, read with its project's label.
     */
    public function waitingLine(): string|null
    {
        if (! $this->isPending()) {
            return null;
        }

        if ($this->access->isOff()) {
            return "{$this->target_label} is turned off once its session ends";
        }

        return "{$this->target_label} becomes {$this->access->phrase()} once its session ends";
    }

    // ----------[ Accessors ]----------

    /**
     * The owner's edit this row records: off for the project, or the access and the workspace it names.
     *
     * @return Attribute<ProjectAccessEdit, never>
     */
    protected function edit(): Attribute
    {
        return Accessor::get(function (): ProjectAccessEdit {
            if ($this->access->isOff()) {
                return ProjectAccessEdit::remove($this->project_id);
            }

            assert($this->environment_id !== null);
            assert($this->source_type !== null);
            assert($this->source_id !== null);
            assert($this->workspace_mode !== null);

            return ProjectAccessEdit::grant(new ProjectWorkspace(
                $this->project_id,
                $this->environment_id,
                $this->source_type,
                $this->source_id,
                $this->workspace_mode,
            ), $this->access->grantedAccess());
        });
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
     * The latest edit of each agent, a waiting one first, with its project's label.
     *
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

    /**
     * The owner's desired access of each agent that differs from its grants: the latest edit of each project while it
     * waits or failed, by agent and then by project.
     *
     * @param  list<string>  $ids
     * @return array<string, array<string, self>>
     */
    public static function findDesiredOfAgents(array $ids): array
    {
        $desired = [];

        $latest = self::query()
            ->forAgents($ids)
            ->latestOfEachProject()
            ->limit(max(count($ids), 1) * self::PROJECTS_PER_AGENT_LIMIT)
            ->get();

        foreach ($latest as $change) {
            if ($change->isPending() || $change->isFailed()) {
                $desired[$change->agent_id][$change->project_id] = $change;
            }
        }

        return $desired;
    }

    /**
     * Whether a change was already recorded for the owner's request.
     */
    public static function hasRequest(string $requestId): bool
    {
        return self::query()->ofRequest($requestId)->exists();
    }

    /**
     * The changes still waiting on the project, of every agent.
     *
     * @return list<self>
     */
    public static function findOpenInProject(string $projectId): array
    {
        $changes = self::query()->pending()->inProject($projectId)->limit(self::OPEN_IN_PROJECT_LIMIT)->get();

        return array_values($changes->all());
    }

    public static function findOpenOf(string $agentId): self|null
    {
        return self::query()->pending()->ofAgent($agentId)->first();
    }

    public static function findLockedOpenOfAgentIn(string $agentId, string $projectId): self|null
    {
        return self::query()->pending()->ofAgent($agentId)->inProject($projectId)->lockForUpdate()->first();
    }

    public static function findLockedOpenWithId(string $agentId, string $changeId): self|null
    {
        return self::query()->pending()->ofAgent($agentId)->whereKey($changeId)->lockForUpdate()->first();
    }

    /**
     * Whether the latest edit of the agent's access to the project failed, so the owner's choice is still to apply.
     */
    public static function hasFailedLatestOfAgentIn(string $agentId, string $projectId): bool
    {
        $latest = self::query()->ofAgent($agentId)->inProject($projectId)->newestFirst()->first();

        return $latest !== null && $latest->isFailed();
    }

    /**
     * @return list<self>
     */
    public static function findWaitingFor(string $sessionId): array
    {
        $changes = self::query()
            ->pending()
            ->awaiting($sessionId)
            ->oldestFirst()
            ->limit(self::PROJECTS_PER_AGENT_LIMIT)
            ->get();

        return array_values($changes->all());
    }

    /**
     * @return list<self>
     */
    public static function findReadyToApply(int $limit): array
    {
        $changes = self::query()
            ->pending()
            ->afterSessionEnd()
            ->limit($limit)
            ->get();

        return array_values($changes->all());
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRequest(Builder $query, string $requestId): void
    {
        $query->where('request_id', $requestId);
    }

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
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('id');
    }

    /**
     * One row for each agent and project: its latest edit.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function latestOfEachProject(Builder $query): void
    {
        $query->distinct(['agent_id', 'project_id'])
            ->orderBy('agent_id')
            ->orderBy('project_id')
            ->orderByDesc('id');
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
