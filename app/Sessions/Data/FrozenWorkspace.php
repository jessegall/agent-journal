<?php

declare(strict_types=1);

namespace App\Sessions\Data;

use App\Projects\Contracts\AgentPlacement;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Enums\WorkspaceMode;
use App\Support\Files\Dtos\RelativeWorkspacePath;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The workspace a start was frozen in: its agent's project, that project's folder and the mode, and the agent's own
 * worktree folder inside the folder when it works in one.
 */
#[MapName(SnakeCaseMapper::class)]
final class FrozenWorkspace extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $folderId,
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
            'folder_id' => $workspace->folderId,
            'mode' => $workspace->mode,
            'worktree' => self::worktree($workspace, $actorId),
        ]);
    }

    private static function worktree(ProjectWorkspace $workspace, string $actorId): string|null
    {
        if ($workspace->mode !== WorkspaceMode::Worktree) {
            return null;
        }

        return RelativeWorkspacePath::agentWorktree($workspace->projectId, $actorId)->path;
    }
}
