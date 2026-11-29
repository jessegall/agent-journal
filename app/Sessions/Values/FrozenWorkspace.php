<?php

declare(strict_types=1);

namespace App\Sessions\Values;

use App\Files\Values\RelativeWorkspacePath;
use App\Models\Agents\Agent;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The workspace a start was frozen in: its agent's project, environment, source and mode, and the agent's own
 * worktree folder inside the source when it works in one.
 */
#[MapName(SnakeCaseMapper::class)]
final class FrozenWorkspace extends Data
{
    public function __construct(
        public readonly string $projectId,
        public readonly string $environmentId,
        public readonly ProjectSourceType $sourceType,
        public readonly string $sourceId,
        public readonly WorkspaceMode $mode,
        public readonly string|null $worktree,
    ) {}

    /**
     * The agent's chosen workspace, as a start of it is frozen.
     */
    public static function of(Agent $agent): self
    {
        $workspace = $agent->chosenWorkspace()->get();

        $worktree = $workspace->mode === WorkspaceMode::Worktree
            ? RelativeWorkspacePath::agentWorktree($workspace->environmentId, $agent->id)->path
            : null;

        return new self(
            $workspace->projectId,
            $workspace->environmentId,
            $workspace->sourceType,
            $workspace->sourceId,
            $workspace->mode,
            $worktree,
        );
    }
}
