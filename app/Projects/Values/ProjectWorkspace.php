<?php

declare(strict_types=1);

namespace App\Projects\Values;

use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;

/**
 * The files an agent works in, chosen once when it is made: its project and environment, the source the files come
 * from, and whether it works in the source itself or in a worktree of its own.
 */
final readonly class ProjectWorkspace
{
    public function __construct(
        public string $projectId,
        public string $environmentId,
        public ProjectSourceType $sourceType,
        public string $sourceId,
        public WorkspaceMode $mode,
    ) {}

    /**
     * The same source worked in the mode given.
     */
    public function withMode(WorkspaceMode $mode): self
    {
        return new self($this->projectId, $this->environmentId, $this->sourceType, $this->sourceId, $mode);
    }
}
