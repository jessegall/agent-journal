<?php

declare(strict_types=1);

namespace App\Projects\Dtos;

use App\Projects\Enums\WorkspaceMode;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * The files an agent works in: its project's verified folder, worked in directly or in a Git worktree of its own.
 *
 * @deprecated
 */
final class ProjectWorkspace extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $folderId,
        public readonly WorkspaceMode $mode,
    ) {}
}
