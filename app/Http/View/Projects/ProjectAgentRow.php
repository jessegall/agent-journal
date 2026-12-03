<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Agents\Models\Agent;
use App\Projects\Enums\WorkspaceMode;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One agent beside a project: its name, the line that says where it works, whether it works in the project shown and
 * the mode it works in there.
 */
#[TypeScript]
final class ProjectAgentRow extends Resource
{
    /**
     * The line beside an agent with no folder: it works in its own scratch folder.
     */
    public const string SCRATCH_LINE = 'Works in scratch';

    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $line,
        public readonly bool $worksHere,
        public readonly WorkspaceMode|null $mode,
    ) {}

    /**
     * An agent that works in the project shown, in the folder itself or in its own worktree; one of a project with no
     * folder keeps its records there and works in scratch.
     */
    public static function inProject(Agent $agent): self
    {
        $mode = $agent->workspace_mode;
        $line = $mode?->workLine() ?? self::SCRATCH_LINE;

        return new self($agent->id, $agent->name, $line, true, $mode);
    }

    /**
     * An agent that works in another project or in scratch, which the owner may give this project.
     */
    public static function outsideProject(Agent $agent): self
    {
        $line = $agent->project_id === null ? self::SCRATCH_LINE : 'Works in another project';

        return new self($agent->id, $agent->name, $line, false, null);
    }
}
