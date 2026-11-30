<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an agent's next session starts, as its conversation names it: the project, environment and machine of its
 * chosen workspace, whether it works in the files directly or in its own worktree, and that worktree's branch.
 */
#[TypeScript]
final class AgentWorkspaceData extends Data
{
    public function __construct(
        public readonly string $project,
        public readonly string $projectId,
        public readonly ProjectSourceType $sourceType,
        public readonly string $sourceId,
        public readonly string $environment,
        public readonly string $machine,
        public readonly WorkspaceMode $mode,
        public readonly string|null $branch,
        // How many projects the agent holds a grant to, the current one among them.
        public readonly int $grantCount,
    ) {}
}
