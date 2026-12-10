<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Models;

use App\Agents\Models\AgentSession;
use App\Agents\Models\Concerns\HasProjectChoice;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Projects\Data\GitObservationReceiptData;
use App\Deprecated\Projects\Dtos\ProjectWorkspace;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Concerns\BelongsToSession;
use App\Deprecated\Sessions\Contracts\SessionRecord;
use App\Deprecated\Sessions\Data\SessionProjectVersion;
use App\Deprecated\Sessions\Events\SessionGitStartRecorded;
use App\Deprecated\Sessions\Events\SessionProjectAdmitted;
use App\Deprecated\Sessions\Events\SessionProjectChanged;
use App\Deprecated\Sessions\Events\SessionProjectReleased;
use App\Deprecated\Sessions\Resources\SessionProjectResource;
use App\Deprecated\Support\Files\Dtos\RelativeWorkspacePath;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One project a session works in, fixed when the session opens: its folder and mode, the agent's own worktree folder
 * in it when it works in one, and whether the session starts in it. The session's container takes the project when a
 * turn is admitted and gives it back when it is confirmed gone; the Git start is recorded once, at its first run.
 *
 * @property string $id
 * @property string $session_id
 * @property string $project_id
 * @property string $folder_id
 * @property WorkspaceMode $mode
 * @property bool $is_main
 * @property string|null $worktree
 * @property CarbonImmutable|null $admitted_at
 * @property CarbonImmutable|null $released_at
 * @property string|null $start_commit
 * @property string|null $start_branch
 * @property CarbonImmutable $created_at
 * @property int $revision
 * @property-read AgentSession $agentSession
 * @property-read Project $project
 * @property-read AgentProjectChoiceData $project_choice
 * @property-read RecordMetadata $record_metadata
 * @property-read AgentSession $session
 * @property-read SessionProjectVersion $version
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class SessionProject extends JournalModel implements SessionRecord
{
    use BelongsToSession;
    use HasProjectChoice;
    use Linkable;

    public const ?string UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'mode' => WorkspaceMode::class,
            'is_main' => 'boolean',
            'revision' => 'integer',
            'admitted_at' => 'immutable_datetime',
            'released_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The session works in the workspace's project, with the agent's own worktree folder there when it works in one.
     */
    public static function create(AgentSession $session, ProjectWorkspace $workspace, bool $isMain): self
    {
        $record = new self();
        $record->prepare($session, $workspace, $isMain);
        $record->saveAndAssert();

        return $record;
    }

    // ----------[ Mutations ]----------

    /**
     * The session's container took the project, with its first admitted turn or the first after a release; a later
     * turn finds it taken.
     */
    public function admit(string $containerFolder): void
    {
        if ($this->isHolding()) {
            return;
        }

        $this->admitted_at = CarbonImmutable::now();
        $this->released_at = null;
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new SessionProjectAdmitted($this->version, $containerFolder));
    }

    /**
     * The agent's projects changed while the session runs: it now works in the project this way.
     */
    public function changeTo(ProjectWorkspace $workspace, bool $isMain, string $agentId, string $containerFolder): void
    {
        $this->folder_id = $workspace->folderId;
        $this->mode = $workspace->mode;
        $this->is_main = $isMain;
        $this->worktree = self::worktreeOf($workspace, $agentId);
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new SessionProjectChanged($this->version, $containerFolder));
    }

    /**
     * The agent no longer works in the project, so the session's next run leaves it out.
     */
    public function remove(): void
    {
        $this->release();
        $this->deleteOrFail();
    }

    /**
     * The session's container is confirmed gone, so it no longer holds the project.
     */
    public function release(): void
    {
        if (! $this->isHolding()) {
            return;
        }

        $this->released_at = CarbonImmutable::now();
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new SessionProjectReleased($this->version));
    }

    /**
     * The Git commit and branch the session found the project at, recorded once at its first run.
     */
    public function recordGitStart(GitObservationReceiptData $observed): void
    {
        if ($this->hasRecordedGitStart()) {
            return;
        }

        $this->start_commit = $observed->commit;
        $this->start_branch = $observed->branch;
        $this->saveAndAssert();
        $this->raise(new SessionGitStartRecorded($this->session_id, $observed->commit, $observed->branch));
    }

    // ----------[ Predicates ]----------

    public function hasRecordedGitStart(): bool
    {
        return $this->start_commit !== null || $this->start_branch !== null;
    }

    public function isHolding(): bool
    {
        return $this->admitted_at !== null && $this->released_at === null;
    }

    // ----------[ Getters ]----------

    public function asResource(): SessionProjectResource
    {
        return SessionProjectResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<SessionProjectVersion, never>
     */
    protected function version(): Attribute
    {
        return Accessor::get(fn () => new SessionProjectVersion($this->id, $this->session_id, $this->project_id, $this->revision));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<AgentSession, $this>
     */
    public function agentSession(): BelongsTo
    {
        return $this->belongsTo(AgentSession::class, 'session_id');
    }

    // ----------[ Internals ]----------

    /**
     * The agent's own worktree folder in the project when it works in one there; none in the folder itself.
     */
    private static function worktreeOf(ProjectWorkspace $workspace, string $agentId): string|null
    {
        if ($workspace->mode !== WorkspaceMode::Worktree) {
            return null;
        }

        return RelativeWorkspacePath::agentWorktree($workspace->projectId, $agentId)->path;
    }

    private function prepare(AgentSession $session, ProjectWorkspace $workspace, bool $isMain): void
    {
        $this->session_id = $session->id;
        $this->project_id = $workspace->projectId;
        $this->folder_id = $workspace->folderId;
        $this->mode = $workspace->mode;
        $this->is_main = $isMain;
        $this->revision = 0;
        $this->worktree = self::worktreeOf($workspace, $session->agent_id);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function mainFirst(Builder $query): void
    {
        $query->orderByDesc('is_main')->orderBy('created_at')->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function holding(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId)->whereNotNull('admitted_at')->whereNull('released_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function atRevision(Builder $query, int $revision): void
    {
        $query->where('revision', $revision);
    }

    /**
     * The project the record belongs to.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
