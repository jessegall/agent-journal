<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Agents\Enums\ProjectAccessSetting;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentProjectChange;
use App\Agents\Models\AgentProjectGrant;
use App\Projects\Enums\WorkspaceMode;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One agent in a project: its name and the line under it, a change waiting for its session or how it holds the
 * project.
 */
#[TypeScript]
final class ProjectAgentRow extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $line,
        public readonly ProjectAccessSetting $access,
        public readonly string|null $waitingChangeId,
        public readonly bool $canMoveHere,
        public readonly WorkspaceMode $mode,
    ) {}

    /**
     * An agent that works in the project shown, whose line says how it holds the project: Read only or Writes.
     */
    public static function inProject(Agent $agent, AgentProjectChange|null $change, AgentProjectGrant $grant): self
    {
        $access = ProjectAccessSetting::from($grant->access->value);

        return self::of($agent, $change, $access, $grant->access->label(), false, $grant->workspace->mode);
    }

    /**
     * An agent that works elsewhere or nowhere, with the access its grant in the shown project holds, off for none; one
     * with a grant there may be moved to work in it, unless a change already waits.
     */
    public static function outsideProject(
        Agent $agent,
        AgentProjectGrant|null $grant,
        AgentProjectChange|null $change,
    ): self {
        $holding = $grant?->access->label() ?? 'Off';
        $canMoveHere = $grant !== null && $change === null;

        $mode = $grant?->workspace->mode ?? WorkspaceMode::Direct;

        return self::of($agent, $change, ProjectAccessSetting::ofGrant($grant), $holding, $canMoveHere, $mode);
    }

    /**
     * The row with its waiting change's line in place of how it holds the project, while that change waits.
     */
    private static function of(
        Agent $agent,
        AgentProjectChange|null $change,
        ProjectAccessSetting $access,
        string $holding,
        bool $canMoveHere,
        WorkspaceMode $mode,
    ): self {
        $waitingId = $change !== null && $change->isPending() ? $change->id : null;

        $line = $change?->waitingLine() ?? $holding;

        return new self($agent->id, $agent->name, $line, $access, $waitingId, $canMoveHere, $mode);
    }
}
