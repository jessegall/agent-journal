<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Projects;

use App\Deprecated\Projects\Enums\ProjectFolderDiagnostic;
use App\Deprecated\Projects\Enums\ProjectWorktreeStatus;
use App\Deprecated\Projects\Models\ProjectWorktree;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One agent's worktree of the shown project: whose it is, its branch, the commit it started from, its path inside the
 * project, where it stands and why it was kept.
 *
 * @deprecated
 */
#[TypeScript]
final class ProjectWorktreeItem extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $agentName,
        public readonly string $branch,
        public readonly string|null $baseCommit,
        public readonly string $path,
        public readonly ProjectWorktreeStatus $status,
        public readonly string|null $diagnostic = null,
    ) {}

    public static function fromProjectWorktree(ProjectWorktree $tree): self
    {
        $treeResource = $tree->asResource();

        $diagnostic = ProjectFolderDiagnostic::sentenceFor($treeResource->diagnostic);

        return new self(
            $treeResource->id,
            $tree->agent->name,
            $treeResource->branch,
            $treeResource->baseCommit,
            $treeResource->relativePath,
            $treeResource->status,
            $diagnostic,
        );
    }
}
