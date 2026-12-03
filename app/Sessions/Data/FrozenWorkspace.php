<?php

declare(strict_types=1);

namespace App\Sessions\Data;

use App\Projects\Contracts\AgentPlacement;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Support\Files\Dtos\RelativeWorkspacePath;
use PhpOption\Option;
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
     * @return Option<self>
     */
    public static function ofAgent(AgentPlacement $agent): Option
    {
        return $agent->currentWorkspace()->map(
            fn (ProjectWorkspace $workspace) => self::ofWorkspace($workspace, $agent->actorId()),
        );
    }

    /**
     * The workspace as a start of the actor freezes it, with the actor's own worktree folder when it works in one.
     */
    public static function ofWorkspace(ProjectWorkspace $workspace, string $actorId): self
    {
        return self::from([
            'project_id' => $workspace->projectId,
            'environment_id' => $workspace->environmentId,
            'source_type' => $workspace->sourceType,
            'source_id' => $workspace->sourceId,
            'mode' => $workspace->mode,
            'worktree' => self::worktree($workspace, $actorId),
        ]);
    }

    public function chosen(): ProjectWorkspace
    {
        return new ProjectWorkspace(
            $this->projectId,
            $this->environmentId,
            $this->sourceType,
            $this->sourceId,
            $this->mode,
        );
    }

    private static function worktree(ProjectWorkspace $workspace, string $actorId): string|null
    {
        if ($workspace->mode !== WorkspaceMode::Worktree) {
            return null;
        }

        return RelativeWorkspacePath::agentWorktree($workspace->environmentId, $actorId)->path;
    }
}
