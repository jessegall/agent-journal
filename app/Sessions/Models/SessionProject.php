<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Agents\Models\AgentSession;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Data\GitObservationReceiptData;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Enums\WorkspaceMode;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Events\SessionGitStartRecorded;
use App\Sessions\Events\SessionProjectAdmitted;
use App\Sessions\Events\SessionProjectChanged;
use App\Sessions\Events\SessionProjectReleased;
use App\Sessions\Resources\SessionProjectResource;
use App\Support\Eloquent\JournalModel;
use App\Support\Files\Dtos\RelativeWorkspacePath;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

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
 *
 * @mixin \Eloquent
 */
final class SessionProject extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const ?string UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'mode' => WorkspaceMode::class,
            'is_main' => 'boolean',
            'admitted_at' => 'immutable_datetime',
            'released_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The session works in the workspace's project, with the agent's own worktree folder there when it works in one.
     */
    public static function create(AgentSession $session, ProjectWorkspace $workspace, bool $isMain): self
    {
        $row = new self();
        $row->session_id = $session->id;
        $row->project_id = $workspace->projectId;
        $row->folder_id = $workspace->folderId;
        $row->mode = $workspace->mode;
        $row->is_main = $isMain;
        $row->worktree = self::worktreeOf($workspace, $session->agent_id);
        $row->saveAndAssert();

        return $row;
    }

    // ----------[ Mutations ]----------

    /**
     * The session's container took the project, with its first admitted turn or the first after a release; a later
     * turn finds it taken.
     */
    public function admit(): void
    {
        if ($this->admitted_at !== null && $this->released_at === null) {
            return;
        }

        $this->admitted_at = CarbonImmutable::now();
        $this->released_at = null;
        $this->saveAndAssert();
        $this->raise(new SessionProjectAdmitted($this->session_id, $this->project_id));
    }

    /**
     * The agent's projects changed while the session runs: it now works in the project this way.
     */
    public function changeTo(ProjectWorkspace $workspace, bool $isMain, string $agentId): void
    {
        $this->folder_id = $workspace->folderId;
        $this->mode = $workspace->mode;
        $this->is_main = $isMain;
        $this->worktree = self::worktreeOf($workspace, $agentId);
        $this->saveAndAssert();
        $this->raise(new SessionProjectChanged($this->session_id, $this->project_id));
    }

    /**
     * The agent no longer works in the project, so the session's next run leaves it out.
     */
    public function leave(): void
    {
        $this->release();
        $this->deleteOrFail();
    }

    /**
     * The session's container is confirmed gone, so it no longer holds the project.
     */
    public function release(): void
    {
        $this->released_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new SessionProjectReleased($this->session_id, $this->project_id));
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

    // ----------[ Queries ]----------

    /**
     * The session's projects, the one it starts in first.
     *
     * @return list<self>
     */
    public static function findOfSession(string $sessionId): array
    {
        return array_values(self::query()->ofSession($sessionId)->mainFirst()->get()->all());
    }

    /**
     * The sessions whose container took the project and has not given it back.
     *
     * @return list<string>
     */
    public static function resolveHolderSessionIds(string $projectId): array
    {
        return array_values(self::query()->holding($projectId)->pluck('session_id')->all());
    }

    public function asResource(): SessionProjectResource
    {
        return SessionProjectResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSession(Builder $query, string $sessionId): void
    {
        $query->where('session_id', $sessionId);
    }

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
}
