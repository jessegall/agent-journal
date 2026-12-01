<?php

declare(strict_types=1);

namespace App\Agents\Values;

use App\Files\Values\RelativeWorkspacePath;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Sessions\Values\FrozenWorkspace;

/**
 * What a session's container has at /workspace: its agent's source worked directly, or the agent's own Git worktree
 * of it, and whether the session may write there, which its access decides apart from the mode.
 */
final readonly class SessionWorkspace
{
    public function __construct(
        public WorkspaceMode $mode,
        public string $environmentId,
        public string $agentId,
        public bool $isWritable,
        public ProjectSourceType $sourceType = ProjectSourceType::Installation,
    ) {}

    /**
     * The agent's frozen workspace choice, writable when the session's access changes files.
     */
    public static function ofFrozen(FrozenWorkspace $workspace, string $agentId, bool $isWritable): self
    {
        return new self($workspace->mode, $workspace->environmentId, $agentId, $isWritable, $workspace->sourceType);
    }

    /**
     * Whether the source is a linked folder, which keeps the journal's own .journal folder.
     */
    public function isLinkedFolder(): bool
    {
        return $this->sourceType === ProjectSourceType::Binding;
    }

    public function isWorktree(): bool
    {
        return $this->mode === WorkspaceMode::Worktree;
    }

    /**
     * The agent's own worktree folder inside the source.
     */
    public function worktree(): RelativeWorkspacePath
    {
        return RelativeWorkspacePath::agentWorktree($this->environmentId, $this->agentId);
    }

    /**
     * The key of the worktree's reservation, as its preparation names its branch and folder: environment and agent.
     */
    public function worktreeReservation(): string
    {
        return "{$this->environmentId}/{$this->agentId}";
    }

    /**
     * The worktree's branch, as its preparation (workspace-worktree.sh) makes it.
     */
    public function worktreeBranch(): string
    {
        return "refs/heads/journal/{$this->worktreeReservation()}";
    }
}
