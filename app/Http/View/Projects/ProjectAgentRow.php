<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Agents\Enums\ProjectAccess;
use App\Agents\Enums\ProjectAccessSetting;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Models\Agents\AgentProjectGrant;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One agent in a project: its name and the line under it, a change waiting for its session or how it holds the
 * project.
 */
#[TypeScript]
final class ProjectAgentRow extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $line,
        public readonly ProjectAccessSetting $access,
        public readonly string|null $waitingChangeId,
        public readonly bool $canMoveHere,
    ) {}

    /**
     * An agent that works in the project shown, whose line says how it holds the project: Read only or Writes.
     */
    public static function inProject(Agent $agent, AgentProjectChange|null $change, ProjectAccess $access): self
    {
        return self::of($agent, $change, ProjectAccessSetting::from($access->value), $access->label(), false);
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

        return self::of($agent, $change, ProjectAccessSetting::ofGrant($grant), $holding, $canMoveHere);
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
    ): self {
        $waitingId = $change !== null && $change->isPending() ? $change->id : null;

        $line = $change?->waitingLine() ?? $holding;

        return new self($agent->id, $agent->name, $line, $access, $waitingId, $canMoveHere);
    }
}
