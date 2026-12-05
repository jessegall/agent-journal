<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Projects\Data\ProjectData;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chosen project read beside the list: the agents in it, the agents that could be assigned, and the places they can
 * be assigned to work in; only the first page of places is offered.
 */
#[TypeScript]
final class ProjectPageTargetData extends Data
{
    public function __construct(
        public readonly ProjectData $project,
        public readonly ProjectAgentList $assigned,
        public readonly ProjectAgentList $others,
        public readonly bool $hasReadyFolder,
        public readonly bool $isDisconnectable,
        public readonly LinkedFolderSection|Optional $linkedFolder,
        public readonly bool $isWritable,
        public readonly bool $allowsWorktrees,
        public readonly string|null $worktreeDiagnostic,
        public readonly ProjectWorktreeList $worktrees,
    ) {}
}
