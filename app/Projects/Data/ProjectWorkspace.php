<?php

declare(strict_types=1);

namespace App\Projects\Data;

use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use Spatie\LaravelData\Dto;

/**
 * The files an agent works in: its project and environment, the source the files come
 * from, and whether it works in the source itself or in a worktree of its own.
 */
final class ProjectWorkspace extends Dto
{
    public function __construct(
        public readonly string $projectId,
        public readonly string $environmentId,
        public readonly ProjectSourceType $sourceType,
        public readonly string $sourceId,
        public readonly WorkspaceMode $mode,
    ) {}

    /**
     * The same source worked in the mode given.
     */
    public function withMode(WorkspaceMode $mode): self
    {
        return clone ($this, ['mode' => $mode]);
    }
}
