<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Projects;

use App\Agents\Models\Agent;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One agent beside a project: its name, the line that says where it works, whether it works in the project shown and
 * the mode it works in there.
 *
 * @deprecated
 */
#[TypeScript]
final class ProjectAgentItem extends Data
{
    /**
     * The line beside an agent with no folder: it works in its own scratch folder.
     */
    public const string SCRATCH_LINE = 'Works in a separate workspace';

    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $line,
        public readonly bool $worksHere,
        public readonly WorkspaceMode|null $mode,
        public readonly bool $isMain,
    ) {}

    /**
     * An agent that works in the project shown, in the folder itself or in its own worktree; one of a project with no
     * folder keeps its records there and works in scratch.
     */
    public static function inProject(Agent $agent, string $projectId): self
    {
        $agentResource = $agent->asResource();

        $mode = $agent->modeIn($projectId);
        $line = $mode?->workLine() ?? self::SCRATCH_LINE;

        return new self($agentResource->id, $agentResource->name, $line, true, $mode, $agentResource->projectId === $projectId);
    }

    /**
     * An agent that works in another project or in scratch, which the owner may give this project.
     */
    public static function outsideProject(Agent $agent): self
    {
        $agentResource = $agent->asResource();

        $line = $agentResource->projectId === null ? self::SCRATCH_LINE : 'Works in another project';

        return new self($agentResource->id, $agentResource->name, $line, false, null, false);
    }
}
